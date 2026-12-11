<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul KMS Personalisasi (Penugasan Kerja) — pindahan dari database placeholder JSON.
 * Struktur kolom sama persis dengan berkas JSON sebelumnya (ERD skripsi Naifah, Tabel 3.9),
 * sehingga App\Services\Kms\KmsStore cukup berganti sumber data tanpa mengubah logika.
 *
 * Kategori tugas memakai tabel bersama `categories`, panduan kerja menautkan ke
 * `knowledge_articles` (artikel Terbit modul Kodifikasi, F-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('instruction')->nullable();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('priority', 20);
            $table->string('status', 20)->index();
            $table->date('due_date')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('task_assignees', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->primary(['task_id', 'user_id']);
        });

        Schema::create('task_knowledge_links', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('knowledge_articles')->cascadeOnDelete();
            $table->primary(['task_id', 'article_id']);
        });

        Schema::create('task_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->json('content');
            $table->unsignedInteger('position');
        });

        Schema::create('task_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('kind', 20); // reference (berkas acuan) | proof (bukti pengerjaan)
            $table->unsignedBigInteger('size');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('task_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('body');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('task_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // data = {task_id, actor_id, message, ...}; task_id di dalam JSON, jadi dihapus oleh aplikasi
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'task_activities', 'task_comments', 'task_attachments', 'task_blocks', 'task_knowledge_links', 'task_assignees', 'tasks'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
