<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin campaigns (کمپین‌ها): a campaign groups a discount with a
     * store/category/product scope and an optional featured-product list.
     * The storefront "active campaigns" endpoint is a later task — this
     * table is admin-managed only.
     */
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 191)->unique();
            // Banner is a URL/path string only (no file upload in this round).
            $table->string('banner', 500)->nullable();
            $table->enum('discount_type', ['percent', 'fixed']);
            // percent: 0–100; fixed: amount in تومان.
            $table->unsignedInteger('discount_value')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            // Plain column here (no FK yet): user_groups is created by
            // migration 170104, which runs AFTER this one — the FK is
            // added there so the migration order stays runnable.
            $table->unsignedBigInteger('target_group_id')->nullable();
            $table->enum('applies_to', ['store', 'category', 'product'])->default('store');
            // Featured product ids: [{kind, id}, ...] — resolved against the catalog at read time.
            $table->json('featured_product_ids')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->timestamps();

            $table->index('status');
            $table->index('target_group_id');
            $table->index('starts_at');
            $table->index('ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
