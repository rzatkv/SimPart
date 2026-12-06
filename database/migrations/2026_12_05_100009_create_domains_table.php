<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table): void {
            $table->string('id', 32)->primary();
            $table->string('name', 191)->unique();
            $table->unsignedBigInteger('price');
            $table->string('status', 32);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('status');
            $table->index('price');
            $table->index('is_available');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domains');
    }
};
