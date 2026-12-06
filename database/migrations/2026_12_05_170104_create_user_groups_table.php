<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * User groups (گروه‌های کاربری): a group carries a discount percent
     * (0–100) that OrderPricing applies after the promo-code discount.
     * Exactly one group is the default (is_default) — members of a
     * deleted group move there. The default group itself cannot be
     * deleted (enforced in the controller).
     */
    public function up(): void
    {
        Schema::create('user_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191);
            $table->string('description', 1000)->nullable();
            $table->string('badge', 191)->nullable();
            // Hex color, e.g. #0ea5e9.
            $table->string('color', 7)->nullable();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->string('notes', 1000)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('is_default');
        });

        // campaigns (migration 170100) runs before this one, so its
        // target_group_id FK is added here, once this table exists.
        // (The target_group_id index already exists from 170100.)
        Schema::table('campaigns', function (Blueprint $table): void {
            $table->foreign('target_group_id')->references('id')->on('user_groups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table): void {
            $table->dropForeign(['target_group_id']);
        });

        Schema::dropIfExists('user_groups');
    }
};
