<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->restrictOnDelete();
            $table->unsignedInteger('journal_version')->default(1)->index();
            $table->unsignedInteger('urutan')->default(1);
            $table->string('kategori', 100);
            $table->string('jam_mulai', 5);
            $table->string('jam_selesai', 5);
            $table->text('uraian');
            $table->text('kendala')->nullable();
            $table->string('photo_path'); // Wajib ada foto untuk setiap kegiatan
            $table->timestamps();

            $table->index(['journal_id', 'journal_version', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_activities');
    }
};
