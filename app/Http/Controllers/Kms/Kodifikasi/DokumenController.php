<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\Kodifikasi\DocumentRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Arsip Dokumen (F-04, UC-03, UC-10): daftar + filter, unggah (versi 1), detail, ubah metadata, hapus.
 * Berkas tersimpan privat di disk 'local'; unduh/pratinjau lewat VersiDokumenController.
 */
class DokumenController extends Controller
{
    use ValidatesFilters;

    public function index(Request $request): View
    {
        $filters = $this->validFilters($request, Document::filterRules());

        $documents = Document::with(['category', 'currentVersion'])
            ->filter($filters) // kategori induk ikut menampilkan dokumen pada sub-kategorinya
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('kms.kodifikasi.dokumen.index', [
            'documents' => $documents,
            'filters' => $filters,
            ...$this->options(),
        ]);
    }

    public function create(): View
    {
        return view('kms.kodifikasi.dokumen.form', ['document' => null, ...$this->options()]);
    }

    public function store(DocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $document = DB::transaction(function () use ($data, $user, $request) {
            $document = Document::create([
                'category_id' => $data['category_id'],
                'uploaded_by' => $user->id,
                'title' => $data['title'],
                'doc_type' => $data['doc_type'],
                'description' => $data['description'] ?? null,
            ]);
            $document->addVersion($request->file('file'), $user, $data['change_note'] ?? 'Versi awal.');

            return $document;
        });

        ActivityLog::record($user, 'document.uploaded', $document, "Mengunggah dokumen \"{$document->title}\" versi 1");

        return to_route('kms.kodifikasi.dokumen.show', $document)->with('status', 'Dokumen berhasil diunggah.');
    }

    public function show(Document $document): View
    {
        $document->load(['category.parent', 'uploader', 'currentVersion']);

        return view('kms.kodifikasi.dokumen.show', [
            'document' => $document,
            'versions' => $document->versions()->with('uploader')->orderByDesc('version_number')->get(),
            'canPreview' => $document->currentVersion
                && in_array($document->currentVersion->mime_type, config('kodifikasi.preview_mimes'), true),
        ]);
    }

    public function edit(Document $document): View
    {
        return view('kms.kodifikasi.dokumen.form', ['document' => $document, ...$this->options()]);
    }

    public function update(DocumentRequest $request, Document $document): RedirectResponse
    {
        $document->update($request->validated());
        ActivityLog::record($request->user(), 'document.updated', $document, "Mengubah informasi dokumen \"{$document->title}\"");

        return to_route('kms.kodifikasi.dokumen.show', $document)->with('status', 'Informasi dokumen diperbarui.');
    }

    /** Hapus dokumen beserta seluruh versinya (cascade) dan berkas fisiknya */
    public function destroy(Request $request, Document $document): RedirectResponse
    {
        DB::transaction(function () use ($request, $document) {
            ActivityLog::record($request->user(), 'document.deleted', $document, "Menghapus dokumen \"{$document->title}\"");
            $document->delete();
        });

        Storage::disk(config('kodifikasi.uploads.disk'))->deleteDirectory(config('kodifikasi.uploads.directory').'/'.$document->id);

        return to_route('kms.kodifikasi.dokumen.index')->with('status', "Dokumen \"{$document->title}\" dihapus.");
    }

    private function options(): array
    {
        return [
            'categories' => Category::whereNull('parent_id')->with(['children' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'docTypes' => config('kodifikasi.doc_types'),
        ];
    }
}
