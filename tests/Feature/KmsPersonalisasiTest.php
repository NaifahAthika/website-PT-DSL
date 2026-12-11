<?php

namespace Tests\Feature;

use App\Services\Kms\KmsStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian KMS Strategi Personalisasi — mengikuti skenario black-box skripsi (BB-01 s.d. BB-06)
 * ditambah aturan peran, notifikasi, lampiran, dan catatan blok.
 *
 * Data awal (database/seeders): 1 Budi (supervisor), 2 Rina, 3 Dimas, 4 Andi, 5 Sari (nonaktif), 6 Admin KM.
 * Tugas: 1 Revisi Packing List (In Progress, Rina), 2 Cek PEB (To-Do, Rina), 3 Booking Busan (To-Do, Dimas),
 *        4 Draft B/L (Under Review, Dimas), 5 PIB (Completed, Andi), 6 Trucking (To-Do, Dimas+Andi).
 * Panduan kerja: artikel Terbit Kodifikasi, id 1 = "Penyiapan Dokumen PEB".
 */
class KmsPersonalisasiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/kms-personalisasi';

    protected function setUp(): void
    {
        parent::setUp();

        // Seeder dijalankan setelah Storage::fake (TestCase) agar berkas contoh tidak ditulis ke storage asli
        $this->seed();
    }

    private function store(): KmsStore
    {
        return $this->app->make(KmsStore::class);
    }

    private function task(int $id): array
    {
        return $this->store()->find('tasks', $id);
    }

    /* ---------------------------------------------------------------- BB-01 */

    public function test_bb01_login_with_correct_credentials_shows_beranda_per_role(): void
    {
        $this->post('/login', ['email' => 'budi@dsl.co.id', 'password' => 'supervisor123'])->assertRedirect(route('portal'));
        $this->get(self::BASE)->assertOk()
            ->assertSee(['Halo,', 'Budi', 'Menunggu Review', 'Data Pegawai', 'Laporan'])
            ->assertSee('Draft B/L konsolidasi LCL');

        $this->get(self::BASE.'/papan')->assertSee('Tugas Baru');
        $this->post('/logout');

        $this->post('/login', ['email' => 'rina@dsl.co.id', 'password' => 'pegawai123'])->assertRedirect(route('portal'));
        $this->get(self::BASE)->assertOk()
            ->assertSee(['Halo,', 'Rina', 'Tenggat Terdekat', 'Revisi Packing List CV Jati'])
            ->assertDontSee(['Data Pegawai', 'Tugas Baru', 'Booking kapal tujuan Busan']);
    }

    /* ---------------------------------------------------------------- BB-02 */

    public function test_bb02_wrong_password_shows_error(): void
    {
        $this->from('/login')->post('/login', ['email' => 'budi@dsl.co.id', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);

        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_login(): void
    {
        $this->from('/login')->post('/login', ['email' => 'sari@dsl.co.id', 'password' => 'pegawai123'])
            ->assertSessionHasErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi Supervisor.']);

        $this->assertGuest();
    }

    public function test_passwords_are_stored_hashed(): void
    {
        $user = $this->store()->find('users', 1);

        $this->assertNotSame('supervisor123', $user['password']);
        $this->assertTrue(password_verify('supervisor123', $user['password']));
    }

    /* ---------------------------------------------------------------- BB-03 */

    public function test_bb03_task_without_title_is_rejected(): void
    {
        $this->actingAsDemo('budi@dsl.co.id')
            ->from(self::BASE.'/tugas/baru')
            ->post(self::BASE.'/tugas', [
                'title' => '', 'category_id' => 1, 'priority' => 'tinggi',
                'due_date' => today()->addDay()->toDateString(), 'assignees' => [2],
            ])
            ->assertRedirect(self::BASE.'/tugas/baru')
            ->assertSessionHasErrors(['title' => 'Judul wajib diisi.']);

        $this->assertCount(6, $this->store()->table('tasks'));
    }

    public function test_supervisor_creates_task_with_assignees_sop_and_reference_file(): void
    {
        $response = $this->actingAsDemo('budi@dsl.co.id')->post(self::BASE.'/tugas', [
            'title' => 'Siapkan dokumen COO', 'instruction' => 'Lengkapi COO form E.', 'category_id' => 1,
            'priority' => 'sedang', 'due_date' => today()->addDays(3)->toDateString(),
            'assignees' => [2, 4], 'sop_ids' => [1],
            'files' => [UploadedFile::fake()->create('acuan.pdf', 100, 'application/pdf')],
        ]);

        $task = $this->store()->table('tasks')->firstWhere('title', 'Siapkan dokumen COO');
        $response->assertRedirect(route('kms.personalisasi.tugas.show', $task['id']));

        $this->assertSame('todo', $task['status']);
        $this->assertEqualsCanonicalizing([2, 4], $this->store()->table('task_assignees')->where('task_id', $task['id'])->pluck('user_id')->all());
        $this->assertSame(1, $this->store()->table('task_knowledge_links')->where('task_id', $task['id'])->count());

        $file = $this->store()->table('task_attachments')->firstWhere('task_id', $task['id']);
        $this->assertSame('reference', $file['kind']);
        Storage::disk('local')->assertExists($file['file_path']);

        // penerima mendapat notifikasi tugas baru (F-13)
        $this->assertSame(2, $this->store()->table('notifications')
            ->where('type', 'task_assigned')->filter(fn ($n) => $n['data']['task_id'] === $task['id'])->count());

        $this->get(route('kms.personalisasi.tugas.show', $task['id']))->assertOk()
            ->assertSee(['Siapkan dokumen COO', 'Penyiapan Dokumen PEB', 'acuan.pdf']);
    }

    public function test_pegawai_cannot_manage_tasks_employees_or_reports(): void
    {
        $this->actingAsDemo('rina@dsl.co.id');

        $this->get(self::BASE.'/tugas/baru')->assertForbidden();
        $this->post(self::BASE.'/tugas', ['title' => 'x'])->assertForbidden();
        $this->delete(self::BASE.'/tugas/1')->assertForbidden();
        $this->get(self::BASE.'/pegawai')->assertForbidden();
        $this->get(self::BASE.'/laporan')->assertForbidden();

        // tugas milik pegawai lain tidak bisa dibuka
        $this->get(self::BASE.'/tugas/3')->assertForbidden();
    }

    /* ---------------------------------------------------------------- BB-04 */

    public function test_bb04_pegawai_moves_card_from_todo_to_in_progress_and_it_is_logged(): void
    {
        $this->actingAsDemo('rina@dsl.co.id')
            ->patchJson(self::BASE.'/tugas/2/status', ['status' => 'in_progress'])
            ->assertOk()
            ->assertJson(['status' => 'in_progress', 'allowed' => ['todo', 'under_review']]);

        $this->assertSame('in_progress', $this->task(2)['status']);

        $log = $this->store()->table('task_activities')->where('task_id', 2)->last();
        $this->assertSame(['todo', 'in_progress', 2], [$log['from_status'], $log['to_status'], $log['user_id']]);
        $this->assertNotEmpty($log['created_at']);

        // pembuat tugas (Budi) diberi tahu
        $this->assertTrue($this->store()->table('notifications')->contains(
            fn ($n) => $n['user_id'] === 1 && $n['type'] === 'status_changed' && $n['data']['task_id'] === 2,
        ));
    }

    /* ---------------------------------------------------------------- BB-05 */

    public function test_bb05_pegawai_cannot_move_card_to_completed(): void
    {
        $this->actingAsDemo('rina@dsl.co.id')
            ->patchJson(self::BASE.'/tugas/1/status', ['status' => 'completed'])
            ->assertForbidden()
            ->assertJson(['message' => 'Hanya Supervisor yang dapat menyetujui tugas menjadi Completed.']);

        $this->assertSame('in_progress', $this->task(1)['status']);
    }

    public function test_pegawai_cannot_change_status_of_task_not_assigned_to_them(): void
    {
        $this->actingAsDemo('rina@dsl.co.id')
            ->patchJson(self::BASE.'/tugas/3/status', ['status' => 'in_progress'])
            ->assertForbidden();

        $this->assertSame('todo', $this->task(3)['status']);
    }

    public function test_supervisor_must_write_revision_note_when_returning_and_can_approve(): void
    {
        $this->actingAsDemo('budi@dsl.co.id');

        $this->patchJson(self::BASE.'/tugas/4/status', ['status' => 'in_progress'])
            ->assertStatus(422)
            ->assertJsonPath('errors.note.0', 'Catatan revisi wajib diisi jika tugas dikembalikan.');

        $this->patch(self::BASE.'/tugas/4/status', ['status' => 'in_progress', 'note' => 'Nomor kontainer belum sesuai.'])
            ->assertRedirect()->assertSessionHas('status');
        $this->assertSame('in_progress', $this->task(4)['status']);
        $this->assertSame('Nomor kontainer belum sesuai.', $this->store()->table('task_activities')->where('task_id', 4)->last()['note']);

        // supervisor tidak boleh menyetujui tugas yang belum diajukan review
        $this->patchJson(self::BASE.'/tugas/4/status', ['status' => 'completed'])->assertForbidden();

        // pegawai mengajukan ulang → supervisor menyetujui
        $this->actingAsDemo('dimas@dsl.co.id')->patchJson(self::BASE.'/tugas/4/status', ['status' => 'under_review'])->assertOk();
        $this->actingAsDemo('budi@dsl.co.id')->patchJson(self::BASE.'/tugas/4/status', ['status' => 'completed'])->assertOk();
        $this->assertSame('completed', $this->task(4)['status']);
    }

    /* ---------------------------------------------------------------- BB-06 */

    public function test_bb06_supervisor_downloads_report_for_a_period(): void
    {
        $this->actingAsDemo('budi@dsl.co.id');
        $period = ['dari' => today()->subDays(7)->toDateString(), 'sampai' => today()->addDays(7)->toDateString()];

        $this->get(self::BASE.'/laporan?'.http_build_query($period))->assertOk()
            ->assertSee(['Laporan Rekapitulasi', 'Pengajuan PIB bahan baku tekstil', 'Unduh Excel', 'Unduh PDF']);

        $excel = $this->get(self::BASE.'/laporan/excel?'.http_build_query($period))->assertOk();
        $this->assertStringContainsString('.xlsx', $excel->headers->get('content-disposition'));

        $pdf = $this->get(self::BASE.'/laporan/pdf?'.http_build_query($period))->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_report_rejects_invalid_period(): void
    {
        $this->actingAsDemo('budi@dsl.co.id')
            ->get(self::BASE.'/laporan?dari=2026-12-10&sampai=2026-12-01')
            ->assertSessionHasErrors('sampai');
    }

    /* ------------------------------------------------- komentar & mention */

    public function test_comment_with_mention_notifies_mentioned_user(): void
    {
        $this->actingAsDemo('rina@dsl.co.id')
            ->post(self::BASE.'/tugas/1/komentar', ['body' => '@Budi invoice revisi sudah masuk, saya lanjutkan.'])
            ->assertRedirect();

        $this->assertTrue($this->store()->table('notifications')->contains(
            fn ($n) => $n['user_id'] === 1 && $n['type'] === 'mentioned' && $n['data']['task_id'] === 1 && $n['read_at'] === null,
        ));

        $this->get(self::BASE.'/tugas/1')->assertSee('invoice revisi sudah masuk');
    }

    public function test_comment_body_is_escaped(): void
    {
        $this->actingAsDemo('rina@dsl.co.id')->post(self::BASE.'/tugas/1/komentar', ['body' => '<script>alert(1)</script>']);

        $this->get(self::BASE.'/tugas/1')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    /* ------------------------------------------------------------ lampiran */

    public function test_upload_proof_accepts_allowed_types_and_rejects_others(): void
    {
        $this->actingAsDemo('rina@dsl.co.id');

        $this->post(self::BASE.'/tugas/1/lampiran', ['kind' => 'proof', 'files' => [UploadedFile::fake()->create('virus.exe', 10)]])
            ->assertSessionHasErrors('files.0');

        $this->post(self::BASE.'/tugas/1/lampiran', ['kind' => 'proof', 'files' => [UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf')]])
            ->assertSessionHasErrors('files.0');

        $this->post(self::BASE.'/tugas/1/lampiran', ['kind' => 'proof', 'files' => [UploadedFile::fake()->image('bukti.png')]])
            ->assertSessionHasNoErrors();

        $file = $this->store()->table('task_attachments')->firstWhere('file_name', 'bukti.png');
        $this->assertSame('proof', $file['kind']);
        $this->get(self::BASE.'/lampiran/'.$file['id'])->assertOk()->assertDownload('bukti.png');

        // pegawai lain tidak bisa mengunduh berkas tugas yang bukan miliknya
        $this->actingAsDemo('andi@dsl.co.id')->get(self::BASE.'/lampiran/'.$file['id'])->assertForbidden();
    }

    public function test_pegawai_cannot_upload_reference_files(): void
    {
        $this->actingAsDemo('rina@dsl.co.id')
            ->post(self::BASE.'/tugas/1/lampiran', ['kind' => 'reference', 'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]])
            ->assertSessionHasErrors('files');
    }

    /* --------------------------------------------------------- catatan blok */

    public function test_assignee_saves_block_notes_and_html_is_sanitized(): void
    {
        $this->actingAsDemo('rina@dsl.co.id')->putJson(self::BASE.'/tugas/1/catatan', ['blocks' => [
            ['type' => 'paragraph', 'data' => ['text' => 'Berat <b onclick="x()">sudah</b> dicek <script>alert(1)</script>']],
            ['type' => 'warning', 'data' => ['title' => 'Kendala', 'message' => 'Menunggu invoice']],
            ['type' => 'raw', 'data' => ['html' => '<iframe>']],
        ]])->assertOk();

        $blocks = $this->store()->table('task_blocks')->where('task_id', 1)->values();
        $this->assertCount(2, $blocks);
        $this->assertSame('Berat <b>sudah</b> dicek alert(1)', $blocks[0]['content']['text']);
        $this->assertSame('warning', $blocks[1]['type']);

        // supervisor hanya membaca
        $this->actingAsDemo('budi@dsl.co.id')->putJson(self::BASE.'/tugas/1/catatan', ['blocks' => []])->assertForbidden();
    }

    /* ---------------------------------------------- notifikasi & tampilan */

    public function test_deadline_reminder_is_created_once_for_tasks_due_soon(): void
    {
        $this->actingAsDemo('rina@dsl.co.id');
        $this->get(self::BASE)->assertOk();
        $this->get(self::BASE.'/notifikasi')->assertOk()->assertSee('Tenggat tugas Revisi Packing List CV Jati tinggal 1 hari');

        $this->assertSame(1, $this->store()->table('notifications')
            ->where('user_id', 2)->where('type', 'deadline')->filter(fn ($n) => $n['data']['task_id'] === 1)->count());
    }

    public function test_opening_notification_marks_it_read(): void
    {
        $this->actingAsDemo('rina@dsl.co.id');
        $notification = $this->store()->table('notifications')->first(fn ($n) => $n['user_id'] === 2 && $n['read_at'] === null);

        $this->get(self::BASE.'/notifikasi/'.$notification['id'])->assertRedirect(route('kms.personalisasi.tugas.show', $notification['data']['task_id']));
        $this->assertNotNull($this->store()->find('notifications', $notification['id'])['read_at']);

        // notifikasi milik orang lain tidak bisa dibuka
        $other = $this->store()->table('notifications')->first(fn ($n) => $n['user_id'] === 1);
        $this->get(self::BASE.'/notifikasi/'.$other['id'])->assertNotFound();
    }

    public function test_board_list_and_calendar_views_render(): void
    {
        $this->actingAsDemo('budi@dsl.co.id');

        $this->get(self::BASE.'/papan')->assertOk()->assertSeeInOrder(['To-Do', 'In Progress', 'Under Review', 'Completed']);
        $this->get(self::BASE.'/kalender')->assertOk()->assertSee(['Kalender Tenggat', 'Booking kapal tujuan Busan']);
        $this->get(self::BASE.'/kalender?bulan=2030-02')->assertOk()->assertSee('Februari 2030');
        $this->get(self::BASE.'/tugas-saya?q=busan')->assertOk()->assertSee('Booking kapal tujuan Busan')->assertDontSee('Revisi Packing List CV Jati');
        $this->get(self::BASE.'/tugas-saya?status=under_review')->assertOk()->assertSee('Draft B/L konsolidasi LCL')->assertDontSee('Booking kapal tujuan Busan');
        $this->get(self::BASE.'/tugas-saya?lingkup=semua&assignee=4')->assertOk()->assertSee('Pengajuan PIB bahan baku tekstil')->assertDontSee('Cek dokumen PEB');
    }

    /* --------------------------------------------------------- data pegawai */

    public function test_supervisor_adds_employee_who_can_then_login_and_can_be_deactivated(): void
    {
        $this->actingAsDemo('budi@dsl.co.id')->post(self::BASE.'/pegawai', [
            'name' => 'Lina Marlina', 'email' => 'lina@dsl.co.id', 'position' => 'Staf Ekspor', 'role' => 'pegawai',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('kms.personalisasi.pegawai.index'));

        $this->post(self::BASE.'/pegawai', [
            'name' => 'Duplikat', 'email' => 'LINA@dsl.co.id', 'position' => 'Staf', 'role' => 'pegawai',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['email' => 'Email sudah digunakan akun lain.']);

        $lina = $this->store()->table('users')->firstWhere('email', 'lina@dsl.co.id');
        $this->patch(self::BASE.'/pegawai/'.$lina['id'].'/status')->assertRedirect();
        $this->assertFalse((bool) $this->store()->find('users', $lina['id'])['is_active']);

        // supervisor tidak dapat menonaktifkan dirinya sendiri
        $this->patch(self::BASE.'/pegawai/1/status')->assertSessionHasErrors('status');

        $this->post('/logout');
        $this->post('/login', ['email' => 'lina@dsl.co.id', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
