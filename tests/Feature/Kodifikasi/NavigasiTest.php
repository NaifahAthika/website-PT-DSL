<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Navigasi: Pilih Portal → Modul Kodifikasi → langsung Beranda (dashboard sesuai peran). */
class NavigasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_reach_the_module_or_its_dashboard(): void
    {
        $this->get('/kms-kodifikasi')->assertRedirect(route('login'));
        $this->get('/kms-kodifikasi/beranda')->assertRedirect(route('login'));
    }

    public function test_module_entry_redirects_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/kms-kodifikasi')
            ->assertRedirect(route('kms.kodifikasi.beranda'))
            ->assertDontSee('Dalam Pengembangan');
    }

    public function test_menu_has_no_duplicate_pages_and_offers_one_global_search(): void
    {
        $this->actingAs(User::factory()->create())->get('/kms-kodifikasi/beranda')->assertOk()
            // satu kotak Pencarian Pengetahuan (F-09) di bar atas untuk semua halaman
            ->assertSee(['id="cari-global"', 'action="'.route('kms.kodifikasi.pencarian').'"', 'data-sidebar-open'], false)
            ->assertSee(['Artikel Pengetahuan', 'Arsip Dokumen', 'Glosarium'])
            // Kontribusi Saya kini tab "Artikel Saya"; Pencarian lewat kotak cari, bukan menu
            ->assertDontSee(['Kontribusi Saya', 'href="'.route('kms.kodifikasi.kontribusi.index').'"'], false)
            ->assertDontSee('>Pencarian<', false);
    }

    public function test_admin_lands_on_the_administrative_dashboard(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->followingRedirects()->get('/kms-kodifikasi')
            ->assertOk()
            ->assertSee(['Ringkasan repositori pengetahuan.', 'Dokumen Arsip', 'Pengguna Aktif', 'Aktivitas Terbaru'])
            ->assertDontSee('Dalam Pengembangan');
    }

    public function test_pegawai_and_supervisor_land_on_the_general_dashboard(): void
    {
        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->followingRedirects()->get('/kms-kodifikasi')
                ->assertOk()
                ->assertSee(['Artikel Terbaru', 'Artikel Paling Sering Diakses'])
                ->assertDontSee(['Dokumen Arsip', 'Pengguna Aktif', 'Aktivitas Terbaru', 'Dalam Pengembangan']);
        }
    }

    public function test_portal_login_flow_reaches_the_dashboard(): void
    {
        User::factory()->create(['email' => 'rina@dsl.co.id', 'role' => User::ROLE_PEGAWAI, 'password' => 'pegawai123']);

        $this->post('/login', ['email' => 'rina@dsl.co.id', 'password' => 'pegawai123'])->assertRedirect(route('portal'));
        $this->get('/portal')->assertOk()->assertSee(route('kms.kodifikasi'), false);

        $this->followingRedirects()->get(route('kms.kodifikasi'))
            ->assertOk()
            ->assertSee('Artikel Terbaru')
            ->assertSee(route('portal'), false); // tombol kembali ke pilih portal tetap ada
    }

    public function test_session_ends_when_the_account_is_deactivated(): void
    {
        $user = User::factory()->create(['email' => 'dimas@dsl.co.id', 'password' => 'pegawai123']);
        $this->post('/login', ['email' => 'dimas@dsl.co.id', 'password' => 'pegawai123'])->assertRedirect(route('portal'));
        $this->get('/kms-kodifikasi/beranda')->assertOk();

        $user->update(['is_active' => false]);
        $this->app['auth']->forgetGuards(); // request berikutnya memuat ulang akun dari database

        $this->get('/kms-kodifikasi/beranda')->assertRedirect(route('login'));
        $this->from('/login')->post('/login', ['email' => 'dimas@dsl.co.id', 'password' => 'pegawai123'])
            ->assertSessionHasErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi Supervisor.']);
    }
}
