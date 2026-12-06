<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operator_id')->constrained('operators')->restrictOnDelete();
            $table->string('number', 20);
            $table->string('number_digits', 11)->unique();
            $table->enum('type', ['permanent', 'credit']);
            $table->unsignedBigInteger('price');
            $table->unsignedTinyInteger('discount_pct')->default(0);
            $table->boolean('is_top')->default(false);
            $table->boolean('is_best')->default(false);
            $table->boolean('is_round')->default(false);
            $table->string('status', 32)->nullable();
            $table->string('condition', 32)->default('نقد');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('operator_id');
            $table->index('type');
            $table->index('is_round');
            $table->index('status');
            $table->index('price');
            $table->index('is_available');
            $table->index('is_top');
            $table->index('is_best');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sims');
    }
};
