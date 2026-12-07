<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('guru_pembimbing_id')
                ->nullable()
                ->after('role')
                ->constrained('users')
                ->nullOnDelete();
        });

        $firstGuruId = DB::table('users')
            ->where('role', 'GURU')
            ->orderBy('id')
            ->value('id');

        if ($firstGuruId !== null) {
            DB::table('users')
                ->where('role', 'SISWA')
                ->whereNull('guru_pembimbing_id')
                ->update(['guru_pembimbing_id' => $firstGuruId]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('guru_pembimbing_id');
        });
    }
};
