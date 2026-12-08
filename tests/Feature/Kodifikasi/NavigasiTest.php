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

    public function test_portal_login_flow_reaches_the_dashboard_through_the_identity_bridge(): void
    {
        // Login JSON (kms-demo) → akun MySQL dengan email yang sama dipakai di repositori
        User::factory()->create(['email' => 'rina@dsl.co.id', 'role' => User::ROLE_PEGAWAI]);

        $this->post('/login', ['email' => 'rina@dsl.co.id', 'password' => 'pegawai123'])->assertRedirect(route('portal'));
        $this->get('/portal')->assertOk()->assertSee(route('kms.kodifikasi'), false);

        $this->followingRedirects()->get(route('kms.kodifikasi'))
            ->assertOk()
            ->assertSee('Artikel Terbaru')
            ->assertSee(route('portal'), false); // tombol kembali ke pilih portal tetap ada
    }

    public function test_accounts_missing_from_the_repository_database_are_refused_at_the_dashboard(): void
    {
        // dimas@ ada di akun JSON tetapi tidak di tabel users MySQL
        $this->actingAsDemo('dimas@dsl.co.id')->get('/kms-kodifikasi')->assertRedirect(route('kms.kodifikasi.beranda'));
        $this->actingAsDemo('dimas@dsl.co.id')->get('/kms-kodifikasi/beranda')->assertForbidden();
    }
}
