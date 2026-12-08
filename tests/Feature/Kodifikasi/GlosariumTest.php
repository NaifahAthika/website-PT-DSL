<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\Glossary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** K4 — F-10 Glosarium: baca & cari untuk semua; kelola khusus Admin; istilah unik tanpa membedakan huruf. */
class GlosariumTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/kms-kodifikasi/glosarium';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_admin_creates_updates_and_deletes_terms_with_activity_log(): void
    {
        $this->actingAs($this->admin)->post(self::BASE, ['term' => '  Bill   of Lading (B/L) ', 'definition' => 'Dokumen pengangkutan barang melalui laut.'])
            ->assertRedirect(route('kms.kodifikasi.glosarium.index'));
        $glossary = Glossary::sole();
        $this->assertSame('Bill of Lading (B/L)', $glossary->term, 'Spasi berlebih dirapikan.');

        $this->put(self::BASE.'/'.$glossary->id, ['term' => 'Bill of Lading', 'definition' => 'Tanda terima barang dan bukti kontrak pengangkutan.'])->assertSessionHasNoErrors();
        $this->assertSame('Bill of Lading', $glossary->fresh()->term);

        $this->delete(self::BASE.'/'.$glossary->id)->assertRedirect(route('kms.kodifikasi.glosarium.index'));
        $this->assertModelMissing($glossary);
        $this->assertSame(['glossary.created', 'glossary.updated', 'glossary.deleted'], ActivityLog::orderBy('id')->pluck('action')->all());
    }

    public function test_term_and_definition_are_validated_and_duplicates_are_rejected(): void
    {
        $this->actingAs($this->admin);
        $existing = Glossary::create(['term' => 'FCL', 'definition' => 'Full Container Load.']);

        $this->post(self::BASE, [])->assertSessionHasErrors(['term', 'definition']);
        $this->post(self::BASE, ['term' => str_repeat('a', 151), 'definition' => 'x'])->assertSessionHasErrors('term');
        $this->post(self::BASE, ['term' => 'LCL', 'definition' => str_repeat('a', 2001)])->assertSessionHasErrors('definition');
        $this->post(self::BASE, ['term' => 'fcl', 'definition' => 'Duplikat huruf kecil.'])->assertSessionHasErrors(['term' => 'Istilah ini sudah ada di glosarium.']);
        $this->post(self::BASE, ['term' => '   ', 'definition' => 'x'])->assertSessionHasErrors('term');

        // mengubah istilah sendiri tanpa mengganti nama tetap boleh
        $this->put(self::BASE.'/'.$existing->id, ['term' => 'FCL', 'definition' => 'Full Container Load (satu kontainer penuh).'])->assertSessionHasNoErrors();
        $this->assertSame(1, Glossary::count());
    }

    public function test_everyone_reads_searches_and_browses_by_letter(): void
    {
        Glossary::create(['term' => 'Bill of Lading', 'definition' => 'Dokumen pengangkutan laut.']);
        Glossary::create(['term' => 'Bea Keluar', 'definition' => 'Pungutan atas barang ekspor.']);
        Glossary::create(['term' => 'Incoterms', 'definition' => 'Aturan perdagangan internasional.']);

        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));

            $this->get(self::BASE)->assertOk()->assertSee(['Bill of Lading', 'Bea Keluar', 'Incoterms'])->assertDontSee('Tambah Istilah');
            $this->get(self::BASE.'?q=pengangkutan')->assertSee('Bill of Lading')->assertDontSee('Incoterms'); // cari pada definisi
            $this->get(self::BASE.'?q=INCO')->assertSee('Incoterms')->assertDontSee('Bea Keluar'); // tanpa membedakan huruf
            $this->get(self::BASE.'?huruf=b')->assertSee(['Bill of Lading', 'Bea Keluar'])->assertDontSee('Incoterms');
            $this->get(self::BASE.'?huruf=zz')->assertOk()->assertSee('Incoterms'); // huruf tidak valid diabaikan
            $this->get(self::BASE.'?q=tidak-ada')->assertSee('Istilah tidak ditemukan');
        }
    }

    public function test_only_admin_can_manage_terms(): void
    {
        $glossary = Glossary::create(['term' => 'FCL', 'definition' => 'Full Container Load.']);

        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));

            $this->get(self::BASE.'/baru')->assertForbidden();
            $this->post(self::BASE, ['term' => 'LCL', 'definition' => 'x'])->assertForbidden();
            $this->get(self::BASE.'/'.$glossary->id.'/ubah')->assertForbidden();
            $this->put(self::BASE.'/'.$glossary->id, ['term' => 'X', 'definition' => 'x'])->assertForbidden();
            $this->delete(self::BASE.'/'.$glossary->id)->assertForbidden();
        }

        $this->assertSame('FCL', $glossary->fresh()->term);
        $this->assertSame(1, Glossary::count());
    }
}
