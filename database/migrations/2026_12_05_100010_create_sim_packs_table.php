<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_packs', function (Blueprint $table): void {
            $table->string('id', 32)->primary();
            $table->string('title', 255);
            $table->foreignId('operator_id')->constrained('operators')->restrictOnDelete();
            $table->unsignedBigInteger('price');
            $table->unsignedTinyInteger('discount_pct')->default(0);
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('operator_id');
            $table->index('price');
            $table->index('is_available');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_packs');
    }
};
