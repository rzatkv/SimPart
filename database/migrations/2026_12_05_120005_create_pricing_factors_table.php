<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pricing factors (SCHEMA.md §27) — the six PRICING_FACTORS rows. */
    public function up(): void
    {
        Schema::create('pricing_factors', function (Blueprint $table) {
            $table->id();
            $table->string('title', 191);
            $table->string('text', 1000);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_factors');
    }
};
