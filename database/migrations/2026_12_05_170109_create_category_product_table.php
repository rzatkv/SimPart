<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Products assigned to a shop category (categories table). The
     * accessory categories use the accessories.category_id FK instead;
     * this pivot is only for the virtual shop chips (operator / round /
     * phones / ...). product_id is VARCHAR because catalog ids are
     * mixed (SIMs are integers, the rest are string slugs).
     */
    public function up(): void
    {
        Schema::create('category_product', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->enum('kind', ['sim', 'phone', 'accessory', 'landline', 'domain', 'pack']);
            $table->string('product_id', 32);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['category_id', 'kind', 'product_id']);
            $table->index(['kind', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_product');
    }
};
