<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('nomor_induk', 50)->index();
            $table->string('nama_siswa');
            $table->string('kelas', 100);
            $table->string('perusahaan');
            $table->date('tanggal')->index();
            $table->string('jam_mulai', 5);
            $table->string('jam_selesai', 5);
            $table->string('kategori', 100);
            $table->text('uraian');
            $table->text('kendala')->nullable();
            $table->string('status', 30)->default('Menunggu_Guru')->index(); // Menunggu_Guru | Disetujui_Final | Revisi_Guru
            $table->string('pemdis_name');
            $table->longText('signature_data');
            $table->timestamp('signed_at');
            $table->text('guru_note')->nullable();
            $table->string('guru_approved_by')->nullable();
            $table->timestamp('guru_approved_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_deleted')->default(false)->index();
            $table->timestamp('deleted_at')->nullable();
            $table->text('deleted_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
