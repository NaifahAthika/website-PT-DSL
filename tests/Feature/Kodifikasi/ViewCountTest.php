<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\Category;
use App\Models\Feedback;
use App\Models\KnowledgeArticle as Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * K5 — penghitung akses artikel: +1 setiap detail artikel Terbit berhasil dibuka (semua peran);
 * tidak dihitung untuk artikel non-Terbit, halaman lain, atau akses yang ditolak.
 */
class ViewCountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pegawai;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->category = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
    }

    private function article(string $status = Article::STATUS_TERBIT, ?User $author = null): Article
    {
        return Article::create([
            'category_id' => $this->category->id, 'author_id' => ($author ?? $this->admin)->id, 'title' => "Artikel {$status}",
            'type' => 'SOP', 'summary' => 'Ringkasan', 'content' => 'Isi', 'status' => $status,
            'published_at' => $status === Article::STATUS_TERBIT ? now()->subDay() : null,
        ]);
    }

    private function views(Article $article): int
    {
        return (int) Article::whereKey($article->id)->value('view_count');
    }

    public function test_each_successful_open_of_a_published_article_adds_one_view_without_touching_updated_at(): void
    {
        $article = $this->article();
        Article::whereKey($article->id)->toBase()->update(['updated_at' => '2026-01-01 08:00:00']);

        $this->actingAs($this->pegawai)->get('/kms-kodifikasi/artikel/'.$article->id)->assertOk()->assertSee('1 kali dilihat');
        $this->get('/kms-kodifikasi/artikel/'.$article->id)->assertSee('2 kali dilihat');
        $this->actingAs($this->admin)->get('/kms-kodifikasi/artikel/'.$article->id)->assertOk();

        $this->assertSame(3, $this->views($article));
        $this->assertSame('2026-01-01 08:00:00', $article->fresh()->updated_at->format('Y-m-d H:i:s'), 'Dibaca tidak sama dengan diperbarui.');
    }

    public function test_unpublished_articles_are_never_counted(): void
    {
        foreach ([Article::STATUS_DRAF, Article::STATUS_MENUNGGU, Article::STATUS_REVISI, Article::STATUS_DITOLAK] as $status) {
            $article = $this->article($status, $this->pegawai);

            $this->actingAs($this->admin)->get('/kms-kodifikasi/artikel/'.$article->id)->assertOk();
            $this->actingAs($this->pegawai)->get('/kms-kodifikasi/artikel/'.$article->id)->assertOk(); // penulisnya sendiri

            $this->assertSame(0, $this->views($article), "Status {$status} tidak boleh dihitung.");
        }
    }

    public function test_other_pages_do_not_count(): void
    {
        $article = $this->article();
        $this->actingAs($this->admin);

        foreach ([
            '/kms-kodifikasi/artikel', '/kms-kodifikasi/artikel?q=Artikel', '/kms-kodifikasi/pencarian?q=Artikel',
            '/kms-kodifikasi/artikel?tab=saya', '/kms-kodifikasi/beranda', '/kms-kodifikasi/artikel/'.$article->id.'/ubah',
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->post('/kms-kodifikasi/artikel/'.$article->id.'/umpan-balik', ['rating' => 5]);

        $this->assertSame(0, $this->views($article));
    }

    public function test_view_count_cannot_be_forged_through_requests(): void
    {
        $article = $this->article();
        $this->actingAs($this->admin);

        $this->get('/kms-kodifikasi/artikel/'.$article->id.'?view_count=999')->assertOk();
        $this->put('/kms-kodifikasi/artikel/'.$article->id, [
            'title' => 'Artikel terbit', 'type' => 'SOP', 'category_id' => $this->category->id, 'view_count' => 5000,
        ])->assertSessionHasNoErrors();
        $this->post('/kms-kodifikasi/artikel', [
            'title' => 'Baru', 'type' => 'SOP', 'category_id' => $this->category->id, 'view_count' => 5000,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->views($article));
        $this->assertSame(0, (int) Article::where('title', 'Baru')->value('view_count'));
    }

    public function test_denied_or_missing_requests_are_not_counted(): void
    {
        $draft = $this->article(Article::STATUS_DRAF);

        $this->actingAs($this->pegawai)->get('/kms-kodifikasi/artikel/'.$draft->id)->assertForbidden();
        $this->get('/kms-kodifikasi/artikel/999999')->assertNotFound();
        auth()->logout();
        $this->get('/kms-kodifikasi/artikel/'.$draft->id)->assertRedirect(route('login'));

        $this->assertSame(0, $this->views($draft));
    }

    public function test_many_sequential_opens_are_all_counted_and_feedback_summary_still_works(): void
    {
        $article = $this->article();
        Feedback::create(['article_id' => $article->id, 'user_id' => $this->pegawai->id, 'rating' => 4]);

        $this->actingAs($this->admin);
        foreach (range(1, 10) as $i) {
            $this->get('/kms-kodifikasi/artikel/'.$article->id)->assertOk();
        }

        $this->assertSame(10, $this->views($article));
        $this->get('/kms-kodifikasi/artikel/'.$article->id)->assertSee('4,0</span>/5', false)->assertSee('1 penilaian')->assertSee('11 kali dilihat');
    }
}
