<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Delivery slots (SCHEMA.md §20). Seed: 5 slots from SEED_DATA.json. */
    public function up(): void
    {
        Schema::create('delivery_slots', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 191)->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_slots');
    }
};
