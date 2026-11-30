<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_platform_admin')->default(false)->after('company_id');
            $table->timestamp('onboarded_at')->nullable()->after('email_verified_at');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedSmallInteger('trial_photos')->default(0)->after('default_background_id');
        });

        // People who already use the app do not need the guided tour.
        DB::table('users')->update(['onboarded_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_platform_admin', 'onboarded_at']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('trial_photos');
        });
    }
};
