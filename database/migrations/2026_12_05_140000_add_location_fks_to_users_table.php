<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the users -> provinces / cities foreign keys.
     *
     * The 130000 migration adds these FKs only when the location tables
     * exist at migrate time; on the dev DB it ran before the orders
     * agent's 1100xx migrations landed, so the columns exist without
     * FKs. This migration adds the missing FKs (idempotent: on a fresh
     * DB the 130000 migration already created them, so this is a no-op).
     */
    public function up(): void
    {
        if (! Schema::hasTable('provinces') || ! Schema::hasTable('cities')) {
            return;
        }

        if (! $this->hasForeignKey('users', 'province_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreign('province_id')->references('id')->on('provinces');
            });
        }

        if (! $this->hasForeignKey('users', 'city_id')) {
            Schema::table('users', function (Blueprint $table): void {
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
                // FK was never created.
            }
            try {
                $table->dropForeign(['city_id']);
            } catch (\Throwable) {
                // FK was never created.
            }
        });
    }

    private function hasForeignKey(string $table, string $column): bool
    {
        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->exists();
    }
};
