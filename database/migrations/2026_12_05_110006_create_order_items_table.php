<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Order items (SCHEMA.md §16) — price/title snapshot at order time. */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['sim', 'phone', 'accessory', 'landline', 'domain', 'pack']);
            $table->string('item_id', 32);
            $table->string('title', 255);
            $table->string('subtitle', 255)->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedBigInteger('price');
            $table->unsignedTinyInteger('discount_pct')->default(0);
            $table->unsignedBigInteger('line_total');
            $table->timestamps();

            $table->index('order_id');
            $table->index(['kind', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
