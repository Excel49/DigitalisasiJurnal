<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('nama_siswa');
            $table->string('nomor_induk', 50)->index();
            $table->unsignedInteger('version_number');
            $table->string('action_type', 20)->index(); // EDIT | SOFT_DELETE
            $table->json('snapshot');
            $table->text('reason');
            $table->timestamp('changed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_revisions');
    }
};
