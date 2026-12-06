<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prefixes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operator_id')->constrained('operators')->restrictOnDelete();
            $table->string('prefix', 4);
            $table->timestamps();

            $table->unique(['operator_id', 'prefix']);
            $table->index('prefix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prefixes');
    }
};
