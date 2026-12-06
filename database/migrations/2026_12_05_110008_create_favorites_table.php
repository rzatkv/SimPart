<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Favorites (علاقه‌مندی‌ها). item_key is the catalog id exactly as the
     * frontend uses it (e.g. 'a55', 'acc2', '13' for a SIM) — the kind
     * tells which catalog table it belongs to.
     */
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['sim', 'phone', 'accessory', 'landline', 'domain', 'pack']);
            $table->string('item_key', 32);
            $table->timestamps();

            $table->unique(['user_id', 'kind', 'item_key']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
