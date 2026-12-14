<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table): void {
            $table->string('pemdis_name')->nullable()->change();
            $table->longText('signature_data')->nullable()->change();
            $table->timestamp('signed_at')->nullable()->change();
        });

        Schema::table('journal_activities', function (Blueprint $table): void {
            $table->string('photo_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('journal_activities', function (Blueprint $table): void {
            $table->string('photo_path')->nullable(false)->change();
        });

        Schema::table('journals', function (Blueprint $table): void {
            $table->string('pemdis_name')->nullable(false)->change();
            $table->longText('signature_data')->nullable(false)->change();
            $table->timestamp('signed_at')->nullable(false)->change();
        });
    }
};
