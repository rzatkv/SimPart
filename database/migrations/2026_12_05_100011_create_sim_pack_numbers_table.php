<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_pack_numbers', function (Blueprint $table): void {
            $table->id();
            $table->string('sim_pack_id', 32);
            $table->foreign('sim_pack_id')->references('id')->on('sim_packs')->cascadeOnDelete();
            $table->string('number', 32);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('sim_pack_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_pack_numbers');
    }
};
