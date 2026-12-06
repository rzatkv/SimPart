<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Category visibility: is_visible on both category tables
     * (categories = shop chips, accessory_categories = accessory
     * groups). sort_order already exists on both tables, so only the
     * visibility flag is added here.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('categories', 'is_visible')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->boolean('is_visible')->default(true)->after('sort_order');
            });
        }

        if (! Schema::hasColumn('accessory_categories', 'is_visible')) {
            Schema::table('accessory_categories', function (Blueprint $table): void {
                $table->boolean('is_visible')->default(true)->after('sort_order');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('categories', 'is_visible')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->dropColumn('is_visible');
            });
        }

        if (Schema::hasColumn('accessory_categories', 'is_visible')) {
            Schema::table('accessory_categories', function (Blueprint $table): void {
                $table->dropColumn('is_visible');
            });
        }
    }
};
