<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add cascading province -> city to users.
     *
     * MUST run after the orders agent's 1100xx migrations create the
     * `provinces` / `cities` tables. The foreign keys are added only when
     * those tables exist at migrate time; if they do not exist yet, the
     * columns are still added (nullable) and the FKs must be added by a
     * follow-up migration once the location tables land.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('province_id')->nullable()->after('representative_national_code');
            $table->unsignedBigInteger('city_id')->nullable()->after('province_id');
        });

        if (Schema::hasTable('provinces') && Schema::hasTable('cities')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreign('province_id')->references('id')->on('provinces');
                $table->foreign('city_id')->references('id')->on('cities');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            try {
                $table->dropForeign(['province_id']);
            } catch (\Throwable) {
                // FK was never created (location tables did not exist).
            }
            try {
                $table->dropForeign(['city_id']);
            } catch (\Throwable) {
                // FK was never created (location tables did not exist).
            }
            $table->dropColumn(['province_id', 'city_id']);
        });
    }
};
