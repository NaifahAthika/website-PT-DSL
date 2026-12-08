<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\Kodifikasi\CategoryRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Kelola Kategori pengetahuan bertingkat (F-03, UC-09) — khusus Admin (CategoryPolicy). */
class KategoriController extends Controller
{
    public function index(): View
    {
        $categories = Category::whereNull('parent_id')
            ->withCount(['documents', 'articles'])
            ->with(['children' => fn ($q) => $q->withCount(['documents', 'articles'])->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('kms.kodifikasi.kategori.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        return view('kms.kodifikasi.kategori.form', ['category' => null, 'parents' => $this->parents()]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());
        ActivityLog::record($request->user(), 'category.created', $category, "Menambah kategori \"{$category->name}\"");

        return to_route('kms.kodifikasi.kategori.index')->with('status', "Kategori \"{$category->name}\" ditambahkan.");
    }

    public function edit(Category $category): View
    {
        return view('kms.kodifikasi.kategori.form', ['category' => $category, 'parents' => $this->parents($category)]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());
        ActivityLog::record($request->user(), 'category.updated', $category, "Mengubah kategori \"{$category->name}\"");

        return to_route('kms.kodifikasi.kategori.index')->with('status', "Kategori \"{$category->name}\" diperbarui.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $reason = match (true) {
            $category->children()->exists() => 'masih memiliki sub-kategori',
            $category->documents()->exists() => 'masih berisi dokumen',
            $category->articles()->exists() => 'masih berisi artikel',
            default => null,
        };

        if ($reason) {
            return back()->withErrors(['category' => "Kategori \"{$category->name}\" tidak dapat dihapus karena {$reason}."]);
        }

        try {
            DB::transaction(function () use ($request, $category) {
                ActivityLog::record($request->user(), 'category.deleted', $category, "Menghapus kategori \"{$category->name}\"");
                $category->delete();
            });
        } catch (QueryException) {
            // pengaman bila kategori dipakai tabel lain (mis. tugas pada modul Personalisasi)
            return back()->withErrors(['category' => "Kategori \"{$category->name}\" masih digunakan data lain sehingga tidak dapat dihapus."]);
        }

        return to_route('kms.kodifikasi.kategori.index')->with('status', "Kategori \"{$category->name}\" dihapus.");
    }

    /** Pilihan kategori induk: hanya kategori tingkat pertama, selain dirinya sendiri */
    private function parents(?Category $except = null)
    {
        return Category::whereNull('parent_id')->when($except, fn ($q) => $q->whereKeyNot($except->id))->orderBy('name')->get();
    }
}
