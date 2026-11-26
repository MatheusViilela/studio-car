<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicle_photos', function (Blueprint $table) {
            $table->string('mask_path')->nullable()->after('thumbnail_path');
            $table->string('processed_thumbnail_path')->nullable()->after('processed_path');
            $table->json('transform')->nullable()->after('processed_thumbnail_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_photos', function (Blueprint $table) {
            $table->dropColumn(['mask_path', 'processed_thumbnail_path', 'transform']);
        });
    }
};
