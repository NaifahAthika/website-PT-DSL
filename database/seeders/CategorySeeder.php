<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Kategori bersama (maks. dua tingkat). Tingkat atas = kategori tugas Personalisasi
 * (id 1 Ekspor, 2 Impor, 3 Customs Clearance); sub-kategori dipakai repositori Kodifikasi.
 */
class CategorySeeder extends Seeder
{
    public const TREE = [
        'Ekspor' => ['Dokumen Ekspor', 'Booking & Stuffing'],
        'Impor' => ['Dokumen Impor', 'Trucking'],
        'Customs Clearance' => ['Pemeriksaan Barang'],
    ];

    public function run(): void
    {
        foreach (array_keys(self::TREE) as $root) {
            Category::updateOrCreate(['slug' => Str::slug($root)], ['name' => $root]);
        }

        foreach (self::TREE as $root => $children) {
            $parentId = Category::where('slug', Str::slug($root))->value('id');

            foreach ($children as $child) {
                Category::updateOrCreate(['slug' => Str::slug($child)], ['name' => $child, 'parent_id' => $parentId]);
            }
        }
    }
}
