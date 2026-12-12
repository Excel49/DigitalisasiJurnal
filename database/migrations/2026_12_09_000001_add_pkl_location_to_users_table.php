<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->decimal('pkl_latitude', 10, 7)->nullable()->after('perusahaan');
            $table->decimal('pkl_longitude', 10, 7)->nullable()->after('pkl_latitude');
            $table->unsignedInteger('pkl_radius_meters')->default(150)->after('pkl_longitude');
            $table->timestamp('pkl_location_locked_at')->nullable()->after('pkl_radius_meters');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'pkl_latitude',
                'pkl_longitude',
                'pkl_radius_meters',
                'pkl_location_locked_at',
            ]);
        });
    }
};
