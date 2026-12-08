<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * K2-B/C — Arsip Dokumen (F-04) dan Versi Dokumen (F-05):
 * unggah privat, validasi berkas (NF-05), akses per peran, pratinjau, unduh, riwayat versi,
 * serta jembatan identitas akun login → users MySQL (lewat email, bukan ID).
 */
class DokumenTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/kms-kodifikasi/dokumen';

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function pdf(string $name = 'sop-peb.pdf', int $kb = 300): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    private function upload(array $overrides = []): Document
    {
        $this->post(self::BASE, [
            'title' => 'SOP Pengurusan PEB', 'doc_type' => 'SOP', 'category_id' => $this->category->id,
            'description' => 'Dokumen acuan PEB', 'file' => $this->pdf(), ...$overrides,
        ])->assertSessionHasNoErrors();

        return Document::latest('id')->firstOrFail();
    }

    private function disk()
    {
        return Storage::disk(config('kodifikasi.uploads.disk'));
    }

    public function test_admin_uploads_a_document_as_private_version_one(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $document = $this->upload();
        $version = $document->currentVersion;

        $this->assertSame(1, $document->current_version);
        $this->assertTrue($document->uploader->is($admin));
        $this->assertSame(1, $version->version_number);
        $this->assertSame('sop-peb.pdf', $version->original_name);
        $this->assertSame('application/pdf', $version->mime_type);
        $this->assertSame('Versi awal.', $version->change_note);
        $this->assertStringStartsWith('kodifikasi/dokumen/'.$document->id.'/', $version->file_path);
        $this->disk()->assertExists($version->file_path);
        $this->assertSame('local', config('kodifikasi.uploads.disk'), 'Berkas harus di disk privat, bukan public.');

        $this->assertDatabaseHas('activity_logs', ['action' => 'document.uploaded', 'subject_id' => $document->id, 'user_id' => $admin->id]);
    }

    public function test_upload_validates_file_type_size_and_required_fields(): void
    {
        $this->actingAs($this->admin());
        $base = ['title' => 'Dokumen', 'doc_type' => 'SOP', 'category_id' => $this->category->id];

        $this->post(self::BASE, [...$base, 'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('file');
        $this->post(self::BASE, [...$base, 'file' => $this->pdf('besar.pdf', config('kodifikasi.uploads.max_kb') + 1)])->assertSessionHasErrors('file');
        $this->post(self::BASE, $base)->assertSessionHasErrors('file');
        $this->post(self::BASE, ['file' => $this->pdf()])->assertSessionHasErrors(['title', 'doc_type', 'category_id']);
        $this->post(self::BASE, [...$base, 'doc_type' => 'Lainnya', 'file' => $this->pdf()])->assertSessionHasErrors('doc_type');

        $this->assertSame(0, Document::count());
        $this->assertSame([], $this->disk()->allFiles('kodifikasi'));
    }

    public function test_allowed_formats_include_docx_xlsx_and_images(): void
    {
        $this->actingAs($this->admin());

        foreach ([
            UploadedFile::fake()->create('formulir.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            UploadedFile::fake()->create('rekap.xlsx', 50, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            UploadedFile::fake()->image('foto.png'),
            UploadedFile::fake()->image('foto.jpg'),
        ] as $file) {
            $this->upload(['title' => $file->getClientOriginalName(), 'file' => $file]);
        }

        $this->assertSame(4, Document::count());
    }

    public function test_pegawai_can_browse_and_download_but_not_manage_documents(): void
    {
        $this->actingAs($this->admin());
        $document = $this->upload();
        $version = $document->currentVersion;

        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->actingAs($pegawai);

        $this->get(self::BASE)->assertOk()->assertSee('SOP Pengurusan PEB')->assertDontSee('Unggah Dokumen');
        $this->get(self::BASE.'/'.$document->id)->assertOk()->assertDontSee('Unggah Versi Baru');
        $this->get(self::BASE.'/'.$document->id.'/versi/'.$version->id.'/unduh')->assertOk()->assertDownload('sop-peb.pdf');

        $this->get(self::BASE.'/baru')->assertForbidden();
        $this->post(self::BASE, ['title' => 'X', 'doc_type' => 'SOP', 'category_id' => $this->category->id, 'file' => $this->pdf()])->assertForbidden();
        $this->get(self::BASE.'/'.$document->id.'/ubah')->assertForbidden();
        $this->put(self::BASE.'/'.$document->id, ['title' => 'X', 'doc_type' => 'SOP', 'category_id' => $this->category->id])->assertForbidden();
        $this->delete(self::BASE.'/'.$document->id)->assertForbidden();
        $this->post(self::BASE.'/'.$document->id.'/versi', ['file' => $this->pdf(), 'change_note' => 'X'])->assertForbidden();

        $this->assertSame(1, Document::count());
    }

    public function test_index_searches_and_filters_including_sub_categories(): void
    {
        $this->actingAs($this->admin());
        $peb = Category::create(['name' => 'PEB', 'slug' => 'peb', 'parent_id' => $this->category->id]);
        $impor = Category::create(['name' => 'Impor', 'slug' => 'impor']);

        $this->upload(['title' => 'SOP Pengurusan PEB', 'category_id' => $peb->id]);
        $this->upload(['title' => 'Formulir Packing List', 'doc_type' => 'Formulir']);
        $this->upload(['title' => 'SOP Pengurusan PIB', 'category_id' => $impor->id, 'description' => 'Acuan pengajuan impor']);

        $this->get(self::BASE.'?q=PEB')->assertSee('SOP Pengurusan PEB')->assertDontSee('SOP Pengurusan PIB');
        $this->get(self::BASE.'?kategori='.$this->category->id)
            ->assertSee(['SOP Pengurusan PEB', 'Formulir Packing List'])->assertDontSee('SOP Pengurusan PIB');
        $this->get(self::BASE.'?jenis=Formulir')->assertSee('Formulir Packing List')->assertDontSee('SOP Pengurusan PEB');
        $this->get(self::BASE.'?q=tidak-ada')->assertSee('Tidak ada dokumen yang cocok');
    }

    public function test_pdf_and_images_preview_inline_while_other_formats_only_download(): void
    {
        $this->actingAs($this->admin());

        $pdf = $this->upload();
        $this->get(self::BASE.'/'.$pdf->id)->assertOk()->assertSee('<iframe', false);
        $this->get(self::BASE.'/'.$pdf->id.'/versi/'.$pdf->currentVersion->id.'/pratinjau')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff')
            ->assertHeader('content-disposition', 'inline; filename=sop-peb.pdf');

        $image = $this->upload(['title' => 'Foto Kontainer', 'file' => UploadedFile::fake()->image('kontainer.png')]);
        $this->get(self::BASE.'/'.$image->id)->assertSee('<img', false);
        $this->get(self::BASE.'/'.$image->id.'/versi/'.$image->currentVersion->id.'/pratinjau')->assertOk()->assertHeader('content-type', 'image/png');

        $docx = $this->upload(['title' => 'Formulir', 'file' => UploadedFile::fake()->create('formulir.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')]);
        $this->get(self::BASE.'/'.$docx->id)->assertSee('Pratinjau tidak tersedia');
        $this->get(self::BASE.'/'.$docx->id.'/versi/'.$docx->currentVersion->id.'/pratinjau')->assertNotFound();
    }

    public function test_new_version_keeps_history_and_updates_current_version(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $document = $this->upload();
        $v1 = $document->currentVersion;

        $this->post(self::BASE.'/'.$document->id.'/versi', ['file' => $this->pdf('sop-peb-rev.pdf')])->assertSessionHasErrors('change_note');
        $this->post(self::BASE.'/'.$document->id.'/versi', ['file' => $this->pdf('sop-peb-rev.pdf'), 'change_note' => 'Penyesuaian alur.'])
            ->assertRedirect(route('kms.kodifikasi.dokumen.show', $document));

        $document->refresh();
        $v2 = $document->currentVersion;
        $this->assertSame(2, $document->current_version);
        $this->assertSame(2, $v2->version_number);
        $this->assertSame('Penyesuaian alur.', $v2->change_note);

        // versi lama tetap utuh dan tetap bisa diunduh
        $this->disk()->assertExists($v1->file_path);
        $this->disk()->assertExists($v2->file_path);
        $this->get(self::BASE.'/'.$document->id.'/versi/'.$v1->id.'/unduh')->assertDownload('sop-peb.pdf');
        $this->get(self::BASE.'/'.$document->id.'/versi/'.$v2->id.'/unduh')->assertDownload('sop-peb-rev.pdf');

        $this->get(self::BASE.'/'.$document->id)->assertSee(['v2', 'v1', 'Penyesuaian alur.', 'Versi awal.']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'document.version_added', 'subject_id' => $document->id]);
    }

    public function test_a_version_cannot_be_reached_through_another_document(): void
    {
        $this->actingAs($this->admin());
        $first = $this->upload();
        $second = $this->upload(['title' => 'Dokumen Lain']);

        $this->get(self::BASE.'/'.$second->id.'/versi/'.$first->currentVersion->id.'/unduh')->assertNotFound();
    }

    public function test_admin_updates_metadata_and_deletes_document_with_all_files(): void
    {
        $this->actingAs($this->admin());
        $document = $this->upload();
        $this->post(self::BASE.'/'.$document->id.'/versi', ['file' => $this->pdf('rev.pdf'), 'change_note' => 'Revisi']);
        $paths = $document->versions()->pluck('file_path');

        $this->put(self::BASE.'/'.$document->id, ['title' => 'SOP PEB 2026', 'doc_type' => 'Panduan', 'category_id' => $this->category->id])
            ->assertRedirect(route('kms.kodifikasi.dokumen.show', $document));
        $this->assertSame('SOP PEB 2026', $document->fresh()->title);
        $this->assertSame(2, $document->fresh()->current_version, 'Ubah metadata tidak mengubah versi.');

        $this->delete(self::BASE.'/'.$document->id)->assertRedirect(route('kms.kodifikasi.dokumen.index'));
        $this->assertModelMissing($document);
        $this->assertDatabaseCount('document_versions', 0);
        foreach ($paths as $path) {
            $this->disk()->assertMissing($path);
        }
        $this->assertSame(['document.uploaded', 'document.version_added', 'document.updated', 'document.deleted'], ActivityLog::pluck('action')->all());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(self::BASE)->assertRedirect(route('login'));
    }

    /* -------------------------------------------- jembatan identitas (login JSON → users MySQL) */

    public function test_login_account_without_database_record_is_forbidden(): void
    {
        // Rina ada di akun placeholder JSON tetapi belum ada di tabel users
        $this->actingAsDemo('rina@dsl.co.id')->get(self::BASE)
            ->assertForbidden()
            ->assertSee('belum terdaftar atau tidak aktif di database repositori');
    }

    public function test_login_account_is_matched_to_database_user_by_email_not_by_id(): void
    {
        User::factory()->create(); // geser ID agar ID MySQL ≠ ID JSON
        $budi = User::factory()->create(['email' => 'budi@dsl.co.id', 'role' => User::ROLE_ADMIN]);
        $this->assertNotSame(1, $budi->id); // Budi = ID 1 di akun JSON

        $this->actingAsDemo('budi@dsl.co.id');
        $document = $this->upload();

        $this->assertSame($budi->id, $document->uploaded_by);
        $this->assertSame($budi->id, $document->currentVersion->uploaded_by);
    }

    public function test_inactive_database_user_is_forbidden(): void
    {
        User::factory()->create(['email' => 'budi@dsl.co.id', 'role' => User::ROLE_ADMIN, 'is_active' => false]);

        $this->actingAsDemo('budi@dsl.co.id')->get(self::BASE)->assertForbidden();
    }
}
