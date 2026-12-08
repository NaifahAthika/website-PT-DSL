<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\Kodifikasi\DocumentVersionRequest;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Versi dokumen (F-05, UC-11): unggah versi baru, unduh versi mana pun, pratinjau PDF/gambar.
 * Berkas dilayani lewat controller (bukan URL publik) sehingga hanya pengguna yang login yang
 * dapat mengaksesnya (NF-02).
 */
class VersiDokumenController extends Controller
{
    public function create(Document $document): View
    {
        return view('kms.kodifikasi.dokumen.versi', ['document' => $document]);
    }

    public function store(DocumentVersionRequest $request, Document $document): RedirectResponse
    {
        $version = $document->addVersion($request->file('file'), $request->user(), $request->validated('change_note'));

        ActivityLog::record($request->user(), 'document.version_added', $document, "Mengunggah versi {$version->version_number} dokumen \"{$document->title}\"");

        return to_route('kms.kodifikasi.dokumen.show', $document)->with('status', "Versi {$version->version_number} berhasil diunggah.");
    }

    public function download(Document $document, DocumentVersion $version): StreamedResponse
    {
        $disk = $this->disk($version);

        return $disk->download($version->file_path, $version->original_name);
    }

    /** Tampil langsung di peramban, hanya untuk PDF dan gambar (B-08) */
    public function preview(Document $document, DocumentVersion $version): StreamedResponse
    {
        abort_unless(in_array($version->mime_type, config('kodifikasi.preview_mimes'), true), 404, 'Pratinjau tidak tersedia untuk format ini.');

        return $this->disk($version)->response($version->file_path, $version->original_name, [
            'Content-Type' => $version->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    private function disk(DocumentVersion $version)
    {
        $disk = Storage::disk(config('kodifikasi.uploads.disk'));
        abort_unless($disk->exists($version->file_path), 404, 'Berkas tidak ditemukan.');

        return $disk;
    }
}
