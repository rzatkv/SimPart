<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Products attached to a campaign (campaign scope = product).
     * product_id is VARCHAR because catalog ids are mixed (SIMs are
     * integers, phones/accessories/landlines/domains/packs are string
     * slugs) — no FK to a single catalog table is possible.
     */
    public function up(): void
    {
        Schema::create('campaign_product', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->enum('kind', ['sim', 'phone', 'accessory', 'landline', 'domain', 'pack']);
            $table->string('product_id', 32);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['campaign_id', 'kind', 'product_id']);
            $table->index(['kind', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_product');
    }
};
