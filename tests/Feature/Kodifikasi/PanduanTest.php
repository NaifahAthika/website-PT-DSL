<?php

namespace Tests\Feature\Kodifikasi;

use App\Http\Controllers\Kms\Kodifikasi\PanduanController;
use App\Models\Category;
use App\Models\Document;
use App\Models\KnowledgeArticle as Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Sisi Kodifikasi F-12: penyedia artikel Terbit & dokumen untuk kolom pemilihan panduan pada formulir tugas. */
class PanduanTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/kms-kodifikasi/panduan';

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->category = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
    }

    private function article(string $title, string $status = Article::STATUS_TERBIT): Article
    {
        return Article::create([
            'category_id' => $this->category->id, 'author_id' => $this->admin->id, 'title' => $title, 'type' => 'SOP',
            'summary' => 'Ringkasan '.$title, 'content' => 'Isi', 'status' => $status,
            'published_at' => $status === Article::STATUS_TERBIT ? now() : null,
        ]);
    }

    private function document(string $title): Document
    {
        return Document::create(['category_id' => $this->category->id, 'uploaded_by' => $this->admin->id, 'title' => $title, 'doc_type' => 'Formulir']);
    }

    public function test_only_published_articles_and_documents_are_offered(): void
    {
        $published = $this->article('Prosedur PEB');
        foreach ([Article::STATUS_DRAF, Article::STATUS_MENUNGGU, Article::STATUS_REVISI, Article::STATUS_DITOLAK] as $status) {
            $this->article("PEB {$status}", $status);
        }
        $document = $this->document('Formulir PEB');

        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR, User::ROLE_ADMIN] as $role) {
            $data = $this->actingAs(User::factory()->create(['role' => $role]))->getJson(self::URL)->assertOk()->json('data');

            $this->assertSame([['artikel', $published->id], ['dokumen', $document->id]], array_map(fn ($i) => [$i['jenis'], $i['id']], $data), $role);
        }
    }

    public function test_items_carry_what_the_task_form_needs(): void
    {
        $article = $this->article('Prosedur PEB');
        $document = $this->document('Formulir PEB');

        $this->actingAs($this->admin)->getJson(self::URL)->assertExactJson(['data' => [
            ['jenis' => 'artikel', 'id' => $article->id, 'judul' => 'Prosedur PEB', 'tipe' => 'SOP', 'kategori' => 'Ekspor',
                'ringkasan' => 'Ringkasan Prosedur PEB', 'url' => route('kms.kodifikasi.artikel.show', $article)],
            ['jenis' => 'dokumen', 'id' => $document->id, 'judul' => 'Formulir PEB', 'tipe' => 'Formulir', 'kategori' => 'Ekspor',
                'versi' => 1, 'url' => route('kms.kodifikasi.dokumen.show', $document)],
        ]]);
    }

    public function test_keyword_and_type_filters(): void
    {
        $peb = $this->article('Prosedur PEB');
        $this->article('Prosedur PIB');
        $this->article('Draf PEB rahasia', Article::STATUS_DRAF);
        $pebDocument = $this->document('Formulir PEB');
        $this->document('Formulir PIB');

        $ids = fn (string $query) => array_map(fn ($i) => $i['jenis'].':'.$i['id'], $this->actingAs($this->admin)->getJson(self::URL.$query)->json('data'));

        $this->assertSame(["artikel:{$peb->id}", "dokumen:{$pebDocument->id}"], $ids('?q=peb'));
        $this->assertSame(["artikel:{$peb->id}"], $ids('?q=peb&jenis=artikel'));
        $this->assertSame(["dokumen:{$pebDocument->id}"], $ids('?q=peb&jenis=dokumen'));
        $this->assertSame([], $ids('?q=tidak-ada'));
        $this->assertSame([], $ids('?q=%25'), 'Karakter wildcard LIKE diperlakukan sebagai teks biasa');
    }

    public function test_results_are_limited_per_type(): void
    {
        foreach (range(1, PanduanController::LIMIT + 2) as $i) {
            $this->article("Artikel {$i}");
        }

        $this->assertCount(PanduanController::LIMIT, $this->actingAs($this->admin)->getJson(self::URL.'?jenis=artikel')->json('data'));
    }

    public function test_invalid_parameters_are_rejected(): void
    {
        $this->actingAs($this->admin)->getJson(self::URL.'?jenis=tugas')->assertUnprocessable()->assertJsonValidationErrors('jenis');
        $this->actingAs($this->admin)->getJson(self::URL.'?q='.str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_access_requires_login_and_an_active_repository_account(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['is_active' => false]))->getJson(self::URL)->assertForbidden();
        $this->actingAsDemo('dimas@dsl.co.id')->getJson(self::URL)->assertForbidden();
    }

    public function test_reading_the_provider_does_not_change_data(): void
    {
        $article = $this->article('Prosedur PEB');

        $this->actingAs($this->admin)->getJson(self::URL)->assertOk();

        $this->assertSame(0, $article->fresh()->view_count, 'Daftar panduan bukan pembukaan detail artikel');
        $this->assertDatabaseCount('activity_logs', 0);
    }
}
