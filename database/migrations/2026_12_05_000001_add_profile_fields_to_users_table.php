<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->unique()->after('nama');
            $table->string('no_telepon', 30)->nullable()->after('email');
            $table->string('profile_photo_path')->nullable()->after('perusahaan');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['email', 'no_telepon', 'profile_photo_path']);
        });
    }
};
