<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Artikel pengetahuan dengan templat kodifikasi (F-06, F-07, F-08):
 * summary = Ringkasan, content = Isi/Langkah Kerja, problem_solution = Kendala & Solusi.
 * Kolom isi nullable agar Draf boleh belum lengkap; kewajiban diisi dicek saat diajukan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('type', 50);
            $table->text('summary')->nullable();
            $table->text('content')->nullable();
            $table->text('problem_solution')->nullable();
            $table->string('status', 30)->default('draf')->index();
            $table->text('review_note')->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_articles');
    }
};
