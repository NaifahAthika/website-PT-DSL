<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** K2-A — Kelola Kategori (F-03): CRUD Admin, maksimal dua tingkat, slug unik, aturan hapus. */
class KategoriTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/kms-kodifikasi/kategori';

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function category(string $name, ?Category $parent = null): Category
    {
        return Category::create(['name' => $name, 'slug' => str($name)->slug(), 'parent_id' => $parent?->id]);
    }

    public function test_admin_creates_and_updates_categories_with_generated_slug(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(self::BASE, ['name' => 'Ekspor', 'description' => 'Pengetahuan ekspor'])
            ->assertRedirect(route('kms.kodifikasi.kategori.index'));
        $ekspor = Category::firstWhere('slug', 'ekspor');
        $this->assertNotNull($ekspor);

        $this->post(self::BASE, ['name' => 'Penentuan Kode HS', 'parent_id' => $ekspor->id]);
        $hs = Category::firstWhere('slug', 'penentuan-kode-hs');
        $this->assertTrue($hs->parent->is($ekspor));

        $this->put(self::BASE.'/'.$hs->id, ['name' => 'Kode HS', 'parent_id' => $ekspor->id])->assertSessionHasNoErrors();
        $this->assertSame('kode-hs', $hs->fresh()->slug);

        $this->get(self::BASE)->assertOk()->assertSee(['Ekspor', 'Kode HS', 'Kelola Kategori']);
        $this->assertSame(['category.created', 'category.created', 'category.updated'], ActivityLog::pluck('action')->all());
    }

    public function test_pegawai_and_supervisor_cannot_manage_categories(): void
    {
        $category = $this->category('Ekspor');

        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(self::BASE)->assertForbidden();
            $this->post(self::BASE, ['name' => 'Impor'])->assertForbidden();
            $this->put(self::BASE.'/'.$category->id, ['name' => 'X'])->assertForbidden();
            $this->delete(self::BASE.'/'.$category->id)->assertForbidden();
        }

        $this->assertSame(1, Category::count());
    }

    public function test_categories_are_limited_to_two_levels_and_cannot_form_a_cycle(): void
    {
        $this->actingAs($this->admin());
        $ekspor = $this->category('Ekspor');
        $peb = $this->category('PEB', $ekspor);

        // Sub-kategori tidak boleh menjadi induk (tingkat ketiga)
        $this->post(self::BASE, ['name' => 'Dokumen PEB', 'parent_id' => $peb->id])->assertSessionHasErrors('parent_id');

        // Kategori yang sudah punya sub-kategori tidak boleh dipindah ke bawah kategori lain
        $impor = $this->category('Impor');
        $this->put(self::BASE.'/'.$ekspor->id, ['name' => 'Ekspor', 'parent_id' => $impor->id])->assertSessionHasErrors('parent_id');

        // Tidak boleh menjadi induk dirinya sendiri
        $this->put(self::BASE.'/'.$impor->id, ['name' => 'Impor', 'parent_id' => $impor->id])->assertSessionHasErrors('parent_id');

        $this->assertNull($ekspor->fresh()->parent_id);
        $this->assertNull($impor->fresh()->parent_id);
    }

    public function test_duplicate_or_empty_names_are_rejected(): void
    {
        $this->actingAs($this->admin());
        $this->category('Ekspor');

        $this->post(self::BASE, ['name' => 'EKSPOR'])->assertSessionHasErrors(['slug' => 'Nama kategori sudah digunakan.']);
        $this->post(self::BASE, ['name' => '!!!'])->assertSessionHasErrors('slug');
        $this->post(self::BASE, ['name' => ''])->assertSessionHasErrors('name');

        $this->assertSame(1, Category::count());
    }

    public function test_categories_in_use_cannot_be_deleted_but_empty_ones_can(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $ekspor = $this->category('Ekspor');
        $peb = $this->category('PEB', $ekspor);
        Document::create(['category_id' => $peb->id, 'uploaded_by' => $admin->id, 'title' => 'SOP PEB', 'doc_type' => 'SOP']);
        $kosong = $this->category('Regulasi');

        $this->delete(self::BASE.'/'.$ekspor->id)->assertSessionHasErrors('category');
        $this->delete(self::BASE.'/'.$peb->id)->assertSessionHasErrors('category');
        $this->delete(self::BASE.'/'.$kosong->id)->assertRedirect(route('kms.kodifikasi.kategori.index'));

        $this->assertModelExists($ekspor);
        $this->assertModelExists($peb);
        $this->assertModelMissing($kosong);
        $this->assertSame(1, ActivityLog::where('action', 'category.deleted')->count());
    }
}
