<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_profile_renders_all_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('PT. Danatrans Service Logistics')
            ->assertSee('Connecting Business.')
            ->assertSee(['id="beranda"', 'id="tentang"', 'id="layanan"', 'id="alur"', 'id="organisasi"', 'id="kontak"'], false)
            ->assertDontSee('id="visi-misi"', false)
            ->assertSee(['Menjadi mitra logistik', 'Pertumbuhan', 'Fleksibel', 'Slamet Rusman', 'Proof of Delivery', 'Loading &amp; Departure'], false)
            ->assertSee(route('login'), false);
    }

    public function test_organization_chart_matches_company_structure(): void
    {
        $response = $this->get('/');

        // Direktur lalu divisi sesuai urutan data perusahaan; tiap kepala divisi tampil sebelum anggotanya
        $response->assertSeeInOrder([
            'Direktur', 'Slamet Rusman',
            'Konsultasi &amp; System', 'Khodim',
            'Ekspor', 'Musriyatul Khomsiyati', 'Nurmanto', 'Suhono', 'Agung',
            'Impor', 'Yudi Harto', 'Nur Wandani',
            'Keuangan', 'Nabila', 'Peni', 'Anggota', 'Suwarto', 'Operasional',
            'Truck', 'Danang Agil', 'Putri', 'Anggota',
        ], false);

        // Posisi Manager kosong & Marketing tidak ada dalam struktur
        $response->assertDontSee('Manager')->assertDontSee('Marketing');
    }

    public function test_public_page_does_not_expose_kms_portal_links(): void
    {
        $this->get('/')
            ->assertDontSee(route('kms.kodifikasi'), false)
            ->assertDontSee(route('kms.personalisasi'), false)
            ->assertDontSee(route('portal'), false);
    }

    public function test_guests_are_redirected_to_login_for_internal_pages(): void
    {
        foreach (['/portal', '/kms-kodifikasi', '/kms-personalisasi'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_employee_can_login_and_choose_portal(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertRedirect(route('portal'));

        $this->get('/portal')
            ->assertOk()
            ->assertSee([route('kms.kodifikasi'), route('kms.personalisasi')], false);

        $this->get('/kms-kodifikasi')->assertOk()->assertSee('Portal KMS Kodifikasi - Dalam Pengembangan');
        $this->get('/kms-personalisasi')->assertOk()->assertSee('Portal KMS Personalisasi - Dalam Pengembangan');
        $this->get('/login')->assertRedirect(route('portal'));

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
