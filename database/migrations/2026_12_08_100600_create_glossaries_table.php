<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Glosarium istilah ekspor-impor (F-10).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('glossaries', function (Blueprint $table) {
            $table->id();
            $table->string('term', 150)->unique();
            $table->text('definition');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('glossaries');
    }
};
