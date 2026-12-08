<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\Kodifikasi\GlossaryRequest;
use App\Models\ActivityLog;
use App\Models\Glossary;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Glosarium istilah ekspor-impor (F-10, UC-04, UC-14, Gbr 3.20): daftar dengan pencarian dan
 * penelusuran huruf awal untuk semua pengguna; tambah/ubah/hapus khusus Admin (GlossaryPolicy).
 */
class GlosariumController extends Controller
{
    use ValidatesFilters;

    public function index(Request $request): View
    {
        $filters = $this->validFilters($request, [
            'q' => ['nullable', 'string', 'max:100'],
            'huruf' => ['nullable', 'string', 'size:1', 'alpha'],
        ]);

        $glossaries = Glossary::search($filters['q'] ?? null)
            ->startingWith(isset($filters['huruf']) ? strtoupper($filters['huruf']) : null)
            ->orderBy('term')
            ->paginate(20)
            ->withQueryString();

        return view('kms.kodifikasi.glosarium.index', ['glossaries' => $glossaries, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('kms.kodifikasi.glosarium.form', ['glossary' => null]);
    }

    public function store(GlossaryRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $glossary = Glossary::create($request->validated());
            ActivityLog::record($request->user(), 'glossary.created', $glossary, "Menambah istilah glosarium \"{$glossary->term}\"");
        });

        return to_route('kms.kodifikasi.glosarium.index')->with('status', 'Istilah ditambahkan ke glosarium.');
    }

    public function edit(Glossary $glossary): View
    {
        return view('kms.kodifikasi.glosarium.form', ['glossary' => $glossary]);
    }

    public function update(GlossaryRequest $request, Glossary $glossary): RedirectResponse
    {
        DB::transaction(function () use ($request, $glossary) {
            $glossary->update($request->validated());
            ActivityLog::record($request->user(), 'glossary.updated', $glossary, "Mengubah istilah glosarium \"{$glossary->term}\"");
        });

        return to_route('kms.kodifikasi.glosarium.index')->with('status', 'Istilah diperbarui.');
    }

    public function destroy(Request $request, Glossary $glossary): RedirectResponse
    {
        DB::transaction(function () use ($request, $glossary) {
            ActivityLog::record($request->user(), 'glossary.deleted', $glossary, "Menghapus istilah glosarium \"{$glossary->term}\"");
            $glossary->delete();
        });

        return to_route('kms.kodifikasi.glosarium.index')->with('status', "Istilah \"{$glossary->term}\" dihapus.");
    }
}
