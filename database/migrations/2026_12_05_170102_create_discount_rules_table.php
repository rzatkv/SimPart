<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Discount rules (قوانین تخفیف): admin-defined rules beyond the
     * seeded promo codes — a code, a percent or fixed amount, a scope
     * (store/category/product) with optional target ids, and a validity
     * window. Enforcement at checkout is a later task; this round only
     * manages the rules.
     */
    public function up(): void
    {
        Schema::create('discount_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->enum('type', ['percent', 'fixed']);
            // percent: 0–100; fixed: amount in تومان.
            $table->unsignedInteger('value')->default(0);
            $table->enum('applies_to', ['store', 'category', 'product'])->default('store');
            // Target ids for category/product scope: [{kind, id}, ...] or plain ids.
            $table->json('target_ids')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index('active');
            $table->index('starts_at');
            $table->index('ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_rules');
    }
};
