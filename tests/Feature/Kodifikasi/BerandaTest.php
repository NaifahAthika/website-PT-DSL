<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\KnowledgeArticle as Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** K5 — F-13 Beranda/Dashboard: statistik Admin dari database; Pegawai & Supervisor hanya artikel Terbit. */
class BerandaTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/kms-kodifikasi/beranda';

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->category = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
    }

    private function article(string $title, string $status = Article::STATUS_TERBIT, int $views = 0, ?string $publishedAt = null): Article
    {
        return Article::create([
            'category_id' => $this->category->id, 'author_id' => $this->admin->id, 'title' => $title, 'type' => 'SOP',
            'summary' => 'r', 'content' => 'i', 'status' => $status, 'view_count' => $views,
            'published_at' => $status === Article::STATUS_TERBIT ? ($publishedAt ?? now()) : null,
        ]);
    }

    public function test_admin_sees_statistics_that_match_the_database(): void
    {
        $this->article('Terbit 1');
        $this->article('Terbit 2');
        $this->article('Menunggu 1', Article::STATUS_MENUNGGU);
        $this->article('Draf 1', Article::STATUS_DRAF);
        foreach (range(1, 3) as $i) {
            Document::create(['category_id' => $this->category->id, 'uploaded_by' => $this->admin->id, 'title' => "Dok {$i}", 'doc_type' => 'SOP']);
        }
        User::factory()->create(['is_active' => false]);
        User::factory()->create(); // aktif

        $response = $this->actingAs($this->admin)->get(self::URL)->assertOk();
        $stats = $response->viewData('stats');

        $this->assertSame(['documents' => 3, 'published' => 2, 'waiting' => 1, 'activeUsers' => 2], $stats);
        $this->assertSame(1, (int) $response->viewData('byStatus')['draf']);
        $response->assertSee(['Dokumen Arsip', 'Artikel Terbit', 'Menunggu Verifikasi', 'Pengguna Aktif', 'Artikel per status:', 'Aktivitas Terbaru']);
    }

    public function test_popular_articles_are_ordered_by_views_with_a_stable_tiebreak(): void
    {
        $this->article('Populer 50', views: 50);
        $this->article('Seri Lama', views: 10, publishedAt: now()->subDays(5)->toDateTimeString());
        $this->article('Seri Baru', views: 10, publishedAt: now()->subDay()->toDateTimeString());
        $this->article('Belum Dibaca', views: 0);
        $this->article('Draf Ramai', Article::STATUS_DRAF, views: 999);

        $popular = $this->actingAs($this->admin)->get(self::URL)->viewData('popular')->pluck('title')->all();

        $this->assertSame(['Populer 50', 'Seri Baru', 'Seri Lama'], $popular, 'Urut view_count, seri → tanggal terbit terbaru; non-Terbit & 0 dikecualikan.');
    }

    public function test_recent_activity_is_shown_to_admin(): void
    {
        $article = $this->article('Prosedur PEB');
        ActivityLog::record($this->admin, 'article.published', $article, 'Menerbitkan langsung artikel "Prosedur PEB"');

        $this->actingAs($this->admin)->get(self::URL)->assertSee(['Menerbitkan langsung artikel', 'Menerbitkan artikel', $this->admin->name]);
    }

    public function test_pegawai_and_supervisor_only_see_published_articles_without_admin_statistics(): void
    {
        $this->article('Artikel Lama', publishedAt: now()->subDays(3)->toDateTimeString(), views: 5);
        $this->article('Artikel Baru', publishedAt: now()->subHour()->toDateTimeString());
        $this->article('Menunggu Rahasia', Article::STATUS_MENUNGGU, views: 100);
        $this->article('Draf Rahasia', Article::STATUS_DRAF, views: 100);
        ActivityLog::record($this->admin, 'article.created', Article::first(), 'Menulis artikel "Draf Rahasia" (Draf)');

        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $response = $this->actingAs(User::factory()->create(['role' => $role]))->get(self::URL)->assertOk();

            $this->assertSame(['Artikel Baru', 'Artikel Lama'], $response->viewData('latest')->pluck('title')->all());
            $this->assertSame(['Artikel Lama'], $response->viewData('popular')->pluck('title')->all());
            $response->assertSee(['Artikel Terbaru', 'Artikel Paling Sering Diakses'])
                ->assertDontSee(['Menunggu Rahasia', 'Draf Rahasia', 'Dokumen Arsip', 'Pengguna Aktif', 'Aktivitas Terbaru', 'Laporan']);
            $this->assertArrayNotHasKey('stats', $response->original->getData(), 'Statistik administrasi tidak dikirim ke view non-Admin.');
            $this->assertArrayNotHasKey('activities', $response->original->getData());
        }
    }

    public function test_empty_states_and_access_rules(): void
    {
        $this->actingAs(User::factory()->create())->get(self::URL)->assertSee(['Belum ada data akses', 'Belum ada artikel terbit']);

        // akun login JSON yang belum terdaftar di database repositori ditolak; tamu diarahkan ke login
        $this->actingAsDemo('rina@dsl.co.id')->get(self::URL)->assertForbidden();
        auth()->logout();
        $this->get(self::URL)->assertRedirect(route('login'));
    }
}
