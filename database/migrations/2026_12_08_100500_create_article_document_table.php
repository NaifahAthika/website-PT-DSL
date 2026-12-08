<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot "Dokumen Terkait" pada artikel (templat kodifikasi, elemen 7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_document', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('knowledge_articles')->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();

            $table->primary(['article_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_document');
    }
};
