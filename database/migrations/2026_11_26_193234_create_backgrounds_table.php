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
        Schema::create('backgrounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('image_path');
            $table->string('thumbnail_path');
            $table->decimal('floor_line', 4, 3);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'position']);
        });

        Schema::table('vehicle_photos', function (Blueprint $table) {
            $table->foreign('background_id')->references('id')->on('backgrounds')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_photos', function (Blueprint $table) {
            $table->dropForeign(['background_id']);
        });

        Schema::dropIfExists('backgrounds');
    }
};
