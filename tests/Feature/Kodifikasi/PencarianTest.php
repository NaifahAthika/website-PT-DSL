<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\Category;
use App\Models\Document;
use App\Models\Glossary;
use App\Models\KnowledgeArticle as Article;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * K4 — F-09 Pencarian & Filter: halaman Pencarian Pengetahuan (artikel Terbit, dokumen, glosarium),
 * filter pada daftar artikel & dokumen, kombinasi filter, pagination, dan pembatasan hak akses.
 */
class PencarianTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pegawai;

    private Category $ekspor;

    private Category $peb;

    private Category $impor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->ekspor = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
        $this->peb = Category::create(['name' => 'PEB', 'slug' => 'peb', 'parent_id' => $this->ekspor->id]);
        $this->impor = Category::create(['name' => 'Impor', 'slug' => 'impor']);
    }

    private function article(string $title, array $attributes = [], array $tags = []): Article
    {
        $article = Article::create([
            'category_id' => $this->peb->id, 'author_id' => $this->admin->id, 'title' => $title, 'type' => 'SOP',
            'summary' => 'Ringkasan', 'content' => 'Isi', 'status' => Article::STATUS_TERBIT, ...$attributes,
        ]);
        foreach ($tags as $name) {
            $article->tags()->attach(Tag::firstOrCreate(['name' => $name]));
        }

        return $article;
    }

    private function document(string $title, array $attributes = []): Document
    {
        return Document::create([
            'category_id' => $this->peb->id, 'uploaded_by' => $this->admin->id, 'title' => $title, 'doc_type' => 'SOP', ...$attributes,
        ]);
    }

    public function test_search_page_finds_published_articles_documents_and_glossary_case_insensitively(): void
    {
        $this->article('Prosedur Pengajuan PEB');
        $this->article('Draf PEB Rahasia', ['status' => Article::STATUS_DRAF]);
        $this->article('Penanganan Jalur Merah', ['content' => 'Langkah bila PEB ditolak']);
        $this->document('SOP Pengurusan PEB');
        Glossary::create(['term' => 'PEB (Pemberitahuan Ekspor Barang)', 'definition' => 'Dokumen pabean ekspor.']);
        Glossary::create(['term' => 'PIB', 'definition' => 'Pemberitahuan Impor Barang.']);

        $this->actingAs($this->pegawai)->get('/kms-kodifikasi/pencarian?q=peb')->assertOk()
            ->assertSee(['Artikel (2)', 'Dokumen (1)', 'Glosarium (1)', 'Prosedur Pengajuan PEB', 'Penanganan Jalur Merah', 'SOP Pengurusan PEB', 'PEB (Pemberitahuan Ekspor Barang)'])
            ->assertDontSee(['Draf PEB Rahasia', 'Pemberitahuan Impor Barang']);

        $this->get('/kms-kodifikasi/pencarian?q=peb&tab=dokumen')->assertSee('SOP Pengurusan PEB')->assertDontSee('Prosedur Pengajuan PEB');
    }

    public function test_search_matches_tags_and_shows_suggestions_when_nothing_is_found(): void
    {
        $this->article('Menentukan Kode Barang', [], ['HS']);

        $this->actingAs($this->pegawai)->get('/kms-kodifikasi/pencarian?q=hs')->assertSee('Menentukan Kode Barang');
        $this->get('/kms-kodifikasi/pencarian?q=tidak-ada-apa-apa')
            ->assertSee(['Tidak ada pengetahuan yang cocok', 'Coba kata kunci:'])
            ->assertSee(route('kms.kodifikasi.pencarian', ['q' => 'HS']), false);
        $this->get('/kms-kodifikasi/pencarian')->assertSee('Masukkan kata kunci');
    }

    public function test_search_filters_combine_and_hide_result_types_they_do_not_apply_to(): void
    {
        $this->article('SOP PEB Ekspor', [], ['PEB']);
        $this->article('Troubleshooting PEB', ['type' => 'Troubleshooting'], ['PEB']);
        $this->article('SOP PIB Impor', ['category_id' => $this->impor->id], ['PIB']);
        $this->document('Formulir PEB', ['doc_type' => 'Formulir']);
        $this->document('SOP PIB', ['category_id' => $this->impor->id]);
        Glossary::create(['term' => 'PEB', 'definition' => 'Ekspor.']);

        $this->actingAs($this->pegawai);

        // kategori induk mencakup sub-kategori; glosarium tidak berkategori → disembunyikan
        $this->get('/kms-kodifikasi/pencarian?kategori='.$this->ekspor->id)
            ->assertSee(['SOP PEB Ekspor', 'Troubleshooting PEB', 'Formulir PEB', 'Glosarium (0)'])->assertDontSee(['SOP PIB Impor', 'SOP PIB']);

        // jenis artikel → dokumen tidak ikut; kombinasi kata kunci + jenis + tag
        $this->get('/kms-kodifikasi/pencarian?q=PEB&jenis=Troubleshooting&tag=peb')
            ->assertSee(['Troubleshooting PEB', 'Artikel (1)', 'Dokumen (0)'])->assertDontSee('SOP PEB Ekspor');

        // jenis dokumen → artikel tidak cocok
        $this->get('/kms-kodifikasi/pencarian?jenis=Formulir')->assertSee(['Formulir PEB', 'Artikel (0)']);

        // tanggal pembaruan
        Article::where('title', 'SOP PIB Impor')->update(['updated_at' => now()->subYear()]);
        $this->get('/kms-kodifikasi/pencarian?q=SOP&dari='.now()->subMonth()->toDateString())
            ->assertSee('SOP PEB Ekspor')->assertDontSee('SOP PIB Impor');
    }

    public function test_invalid_filter_values_are_ignored_safely(): void
    {
        $this->article('Prosedur Pengajuan PEB');

        $this->actingAs($this->pegawai)
            ->get('/kms-kodifikasi/pencarian?q=PEB&kategori=abc&jenis=%27%20OR%201=1&dari=kemarin&tab=hacker')
            ->assertOk()->assertSee('Prosedur Pengajuan PEB');
        $this->get('/kms-kodifikasi/pencarian?q='.urlencode("' OR '1'='1"))->assertOk()->assertSee('Tidak ada pengetahuan yang cocok');
    }

    public function test_article_list_filters_and_pagination_keep_query_parameters(): void
    {
        foreach (range(1, 17) as $i) {
            $this->article("Panduan PEB {$i}", [], ['PEB']);
        }
        $this->article('Panduan Impor', ['category_id' => $this->impor->id]);

        $this->actingAs($this->pegawai);
        $page = $this->get('/kms-kodifikasi/artikel?q=Panduan&tag=PEB')->assertOk()->assertDontSee('Panduan Impor');
        $page->assertSee('q=Panduan', false)->assertSee('tag=PEB', false)->assertSee('page=2', false);

        $this->get('/kms-kodifikasi/artikel?kategori='.$this->impor->id)->assertSee('Panduan Impor')->assertDontSee('Panduan PEB 1<', false);
        $this->get('/kms-kodifikasi/artikel?jenis=FAQ')->assertSee('Tidak ada artikel yang cocok');
    }

    public function test_status_filter_is_admin_only_and_others_never_see_internal_articles(): void
    {
        $this->article('Artikel Terbit');
        $this->article('Artikel Menunggu', ['status' => Article::STATUS_MENUNGGU]);

        $this->actingAs($this->pegawai)->get('/kms-kodifikasi/artikel?status=menunggu_verifikasi&q=Artikel')
            ->assertSee('Artikel Terbit')->assertDontSee('Artikel Menunggu');
        $this->get('/kms-kodifikasi/pencarian?q=Artikel')->assertDontSee('Artikel Menunggu');

        $this->actingAs($this->admin)->get('/kms-kodifikasi/artikel?status=menunggu_verifikasi&q=Artikel')
            ->assertSee('Artikel Menunggu')->assertDontSee('Artikel Terbit');
    }

    public function test_document_list_combines_keyword_category_and_type(): void
    {
        $this->document('SOP Pengurusan PEB');
        $this->document('Formulir PEB', ['doc_type' => 'Formulir']);
        $this->document('SOP PIB', ['category_id' => $this->impor->id]);

        $this->actingAs($this->pegawai)
            ->get('/kms-kodifikasi/dokumen?q=peb&kategori='.$this->ekspor->id.'&jenis=SOP')
            ->assertSee('SOP Pengurusan PEB')->assertDontSee(['Formulir PEB', 'SOP PIB']);
        $this->get('/kms-kodifikasi/dokumen?jenis=Tidak-Ada')->assertSee(['SOP Pengurusan PEB', 'SOP PIB']); // jenis tidak valid diabaikan
    }
}
