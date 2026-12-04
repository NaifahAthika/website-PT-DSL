<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Auth\DemoUser;
use App\Http\Controllers\Controller;
use App\Services\Kms\Directory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Data Pegawai: tambah, ubah, nonaktifkan akun — khusus Supervisor (F-02) */
class PegawaiController extends Controller
{
    public function __construct(private readonly Directory $directory) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $users = $this->directory->users()
            ->when($q !== '', fn ($c) => $c->filter(fn (DemoUser $u) => Str::contains(mb_strtolower("{$u->name} {$u->email} {$u->position}"), mb_strtolower($q))))
            ->sortBy([fn ($a, $b) => $b->is_active <=> $a->is_active, fn ($a, $b) => $a->name <=> $b->name])
            ->values();

        return view('kms.personalisasi.pegawai.index', ['users' => $users, 'q' => $q]);
    }

    public function create(): View
    {
        return view('kms.personalisasi.pegawai.form', ['employee' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->directory->createUser($this->validated($request));

        return to_route('kms.personalisasi.pegawai.index')->with('status', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function edit(int $user): View
    {
        return view('kms.personalisasi.pegawai.form', ['employee' => $this->directory->user($user) ?? abort(404)]);
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        $employee = $this->directory->user($user) ?? abort(404);
        $data = $this->validated($request, $employee);

        if ((int) $employee->id === (int) $request->user()->id && $data['role'] !== DemoUser::SUPERVISOR) {
            return back()->withErrors(['role' => 'Anda tidak dapat menurunkan peran akun Anda sendiri.'])->withInput();
        }

        $this->directory->updateUser($employee->id, $data);

        return to_route('kms.personalisasi.pegawai.index')->with('status', "Data {$data['name']} diperbarui.");
    }

    /** Aktifkan / nonaktifkan akun. Akun nonaktif tidak bisa login dan tidak bisa diberi tugas. */
    public function toggle(Request $request, int $user): RedirectResponse
    {
        $employee = $this->directory->user($user) ?? abort(404);

        if ((int) $employee->id === (int) $request->user()->id) {
            return back()->withErrors(['status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $this->directory->setActive($employee->id, ! $employee->is_active);

        return back()->with('status', "Akun {$employee->name} ".($employee->is_active ? 'dinonaktifkan.' : 'diaktifkan kembali.'));
    }

    private function validated(Request $request, ?DemoUser $employee = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', function ($attribute, $value, $fail) use ($employee) {
                if ($this->directory->emailTaken($value, $employee?->id)) {
                    $fail('Email sudah digunakan akun lain.');
                }
            }],
            'position' => ['required', 'string', 'max:100'],
            'role' => ['required', 'in:'.DemoUser::SUPERVISOR.','.DemoUser::PEGAWAI],
            'password' => [$employee ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'name' => 'nama', 'position' => 'jabatan', 'role' => 'peran', 'password' => 'kata sandi',
        ]);
    }
}
