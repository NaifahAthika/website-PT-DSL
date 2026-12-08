<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\KnowledgeArticle as Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * K5 — F-14 Laporan rekapitulasi (Admin): Rekap Dokumen & Artikel per kategori induk dan
 * Aktivitas Pengelolaan Pengetahuan, dalam periode; pratinjau, Excel, PDF; validasi & otorisasi.
 */
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/kms-kodifikasi/laporan';

    private const PERIOD = 'dari=2026-09-01&sampai=2026-09-30';

    private User $admin;

    private User $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Sari KM']);
        $this->pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI, 'name' => 'Rina']);
    }

    /** Data September 2026 + data di luar periode (Agustus) yang tidak boleh ikut terhitung */
    private function seedRecapData(): void
    {
        $at = fn (string $model, int $id, string $column, string $date) => DB::table($model)->where('id', $id)->update([$column => $date]);

        $ekspor = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
        $peb = Category::create(['name' => 'PEB', 'slug' => 'peb', 'parent_id' => $ekspor->id]);
        $impor = Category::create(['name' => 'Impor', 'slug' => 'impor']);
        Category::create(['name' => 'Regulasi', 'slug' => 'regulasi']); // tanpa data → baris 0

        // Dokumen baru: Ekspor 2 (1 via sub-kategori PEB), Impor 1; satu di luar periode
        foreach ([[$ekspor, '2026-09-02'], [$peb, '2026-09-15'], [$impor, '2026-09-30 23:30:00'], [$impor, '2026-08-31']] as $i => [$cat, $date]) {
            $doc = Document::create(['category_id' => $cat->id, 'uploaded_by' => $this->admin->id, 'title' => "Dok {$i}", 'doc_type' => 'SOP']);
            $at('documents', $doc->id, 'created_at', $date);
            $v1 = $doc->versions()->create(['uploaded_by' => $this->admin->id, 'version_number' => 1, 'file_path' => "x{$i}", 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 1]);
            $at('document_versions', $v1->id, 'created_at', $date);
        }
        // Revisi dokumen: versi ke-2 dokumen PEB di periode (Ekspor +1); versi ke-2 di luar periode tidak dihitung
        $pebDoc = Document::where('category_id', $peb->id)->first();
        $v2 = $pebDoc->versions()->create(['uploaded_by' => $this->admin->id, 'version_number' => 2, 'file_path' => 'v2', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 1]);
        $at('document_versions', $v2->id, 'created_at', '2026-09-20');
        $old = Document::where('category_id', $impor->id)->orderBy('id')->first();
        $v2b = $old->versions()->create(['uploaded_by' => $this->admin->id, 'version_number' => 2, 'file_path' => 'v2b', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 1]);
        $at('document_versions', $v2b->id, 'created_at', '2026-10-01');

        // Artikel: terbit di periode (Ekspor 2, Impor 1), terbit di luar periode, menunggu (tidak terbit)
        $article = fn (Category $cat, User $author, string $status, string $created, ?string $published) => tap(Article::create([
            'category_id' => $cat->id, 'author_id' => $author->id, 'title' => 'A', 'type' => 'SOP', 'status' => $status, 'published_at' => $published,
        ]), fn ($a) => $at('knowledge_articles', $a->id, 'created_at', $created));
        $article($ekspor, $this->admin, 'terbit', '2026-09-03', '2026-09-03');
        $article($peb, $this->pegawai, 'terbit', '2026-09-05', '2026-09-10');      // kontribusi Ekspor + terbit Ekspor
        $article($impor, $this->pegawai, 'menunggu_verifikasi', '2026-09-12', null); // kontribusi Impor
        $article($impor, $this->admin, 'terbit', '2026-09-25', '2026-09-26');
        $article($impor, $this->pegawai, 'terbit', '2026-07-01', '2026-08-15');     // di luar periode
    }

    private function expectedRecap(): array
    {
        return [
            ['category' => 'Ekspor', 'dokumen_baru' => 2, 'revisi_dokumen' => 1, 'artikel_terbit' => 2, 'kontribusi_pegawai' => 1],
            ['category' => 'Impor', 'dokumen_baru' => 1, 'revisi_dokumen' => 0, 'artikel_terbit' => 1, 'kontribusi_pegawai' => 1],
            ['category' => 'Regulasi', 'dokumen_baru' => 0, 'revisi_dokumen' => 0, 'artikel_terbit' => 0, 'kontribusi_pegawai' => 0],
        ];
    }

    public function test_recap_preview_counts_per_parent_category_within_the_period(): void
    {
        $this->seedRecapData();

        $response = $this->actingAs($this->admin)->get(self::BASE.'?jenis=rekap&'.self::PERIOD)->assertOk();
        $recap = $response->viewData('recap');

        $this->assertSame($this->expectedRecap(), $recap['rows']);
        $this->assertSame(['dokumen_baru' => 3, 'revisi_dokumen' => 1, 'artikel_terbit' => 3, 'kontribusi_pegawai' => 2], $recap['totals']);
        $response->assertSee(['Rekap Dokumen dan Artikel', '1 September 2026', '30 September 2026', 'Unduh PDF', 'Unduh Excel'])
            ->assertSee(route('kms.kodifikasi.laporan.excel', ['jenis' => 'rekap', 'dari' => '2026-09-01', 'sampai' => '2026-09-30']));
    }

    public function test_recap_excel_contains_the_same_numbers_including_zeros(): void
    {
        $this->seedRecapData();

        $response = $this->actingAs($this->admin)->get(self::BASE.'/excel?jenis=rekap&'.self::PERIOD)
            ->assertOk()->assertDownload('laporan-rekap-pengetahuan_20260901-20260930.xlsx');

        $sheet = IOFactory::load($response->getFile()->getPathname())->getActiveSheet()->toArray(null, true, false); // nilai mentah sel, bukan teks terformat
        $this->assertSame(['Kategori', 'Dokumen Baru', 'Revisi Dokumen', 'Artikel Terbit', 'Kontribusi Pegawai'], $sheet[0]);
        $this->assertSame(['Ekspor', 2, 1, 2, 1], $sheet[1]);
        $this->assertSame(['Regulasi', 0, 0, 0, 0], $sheet[3], 'Angka 0 tetap tertulis, bukan sel kosong.');
        $this->assertSame(['Total', 3, 1, 3, 2], $sheet[4]);
    }

    public function test_activity_report_preview_excel_and_pdf_list_logs_in_the_period(): void
    {
        $category = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
        $inside = ActivityLog::record($this->admin, 'category.created', $category, 'Menambah kategori "Ekspor"');
        $inside->forceFill(['created_at' => '2026-09-10 09:15:00'])->save();
        $outside = ActivityLog::record($this->pegawai, 'feedback.created', $category, 'Di luar periode');
        $outside->forceFill(['created_at' => '2026-10-02 10:00:00'])->save();

        $this->actingAs($this->admin)->get(self::BASE.'?jenis=aktivitas&'.self::PERIOD)->assertOk()
            ->assertSee(['Total 1 aktivitas', 'Menambah kategori', 'Menambah kategori "Ekspor"', 'Sari KM', '10/09/2026 09.15'])
            ->assertDontSee('Di luar periode');

        $excel = $this->get(self::BASE.'/excel?jenis=aktivitas&'.self::PERIOD)->assertOk()->assertDownload('laporan-aktivitas-pengetahuan_20260901-20260930.xlsx');
        $rows = IOFactory::load($excel->getFile()->getPathname())->getActiveSheet()->toArray();
        $this->assertSame(['Waktu', 'Pengguna', 'Peran', 'Aktivitas', 'Keterangan'], $rows[0]);
        $this->assertSame(['10/09/2026 09:15', 'Sari KM', 'Knowledge Manager', 'Menambah kategori', 'Menambah kategori "Ekspor"'], $rows[1]);
        $this->assertCount(2, $rows);

        $pdf = $this->get(self::BASE.'/pdf?jenis=aktivitas&'.self::PERIOD)->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('laporan-aktivitas-pengetahuan_20260901-20260930.pdf', $pdf->headers->get('content-disposition'));
    }

    public function test_recap_pdf_downloads(): void
    {
        $this->seedRecapData();

        $pdf = $this->actingAs($this->admin)->get(self::BASE.'/pdf?jenis=rekap&'.self::PERIOD)->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('laporan-rekap-pengetahuan_20260901-20260930.pdf', $pdf->headers->get('content-disposition'));
    }

    public function test_dates_and_report_type_are_validated(): void
    {
        $this->actingAs($this->admin);

        foreach (['', '/excel', '/pdf'] as $suffix) {
            $this->get(self::BASE.$suffix.'?jenis=rekap&dari=2026-09-30&sampai=2026-09-01')
                ->assertRedirect(route('kms.kodifikasi.laporan.index'))
                ->assertSessionHasErrors(['sampai' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.']);
        }
        $this->get(self::BASE.'?dari=30-09-2026')->assertSessionHasErrors('dari');
        $this->get(self::BASE.'?jenis=gaji')->assertSessionHasErrors('jenis');

        // tanpa parameter: bulan berjalan
        $response = $this->get(self::BASE)->assertOk();
        $this->assertSame(now()->startOfMonth()->toDateString(), $response->viewData('from')->toDateString());
        $this->assertSame(now()->endOfMonth()->toDateString(), $response->viewData('to')->toDateString());
    }

    public function test_only_admin_can_view_or_download_reports(): void
    {
        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));

            $this->get(self::BASE)->assertForbidden();
            $this->get(self::BASE.'/excel?jenis=rekap')->assertForbidden();
            $this->get(self::BASE.'/pdf?jenis=aktivitas')->assertForbidden();
            $this->get('/kms-kodifikasi/beranda')->assertDontSee(route('kms.kodifikasi.laporan.index'), false);
        }

        auth()->logout();
        $this->get(self::BASE)->assertRedirect(route('login'));
    }
}
