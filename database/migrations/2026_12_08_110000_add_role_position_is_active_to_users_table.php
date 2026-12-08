<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel bersama users: kolom peran sesuai ERD Gabungan (role, position, is_active).
 * Hanya menambah kolom; data lama tidak diubah selain menerima nilai default.
 * role: admin (Knowledge Manager) | supervisor | pegawai — keputusan kerja A-01.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('pegawai')->index()->after('password');
            $table->string('position', 100)->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'position', 'is_active']);
        });
    }
};
