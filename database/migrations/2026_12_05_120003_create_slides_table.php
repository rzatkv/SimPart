<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Homepage hero slides (SCHEMA.md §23). Media are FILES under
     * storage/app/public/slides/ served via the public/storage symlink —
     * never base64. The video slide has sort_order 0 (video first).
     * Slide titles keep their NBSP (\u00A0) before the final word(s).
     */
    public function up(): void
    {
        Schema::create('slides', function (Blueprint $table) {
            $table->id();
            $table->string('badge', 191)->nullable();
            $table->string('title', 255);
            $table->string('text', 1000)->nullable();
            $table->string('cta', 191)->nullable();
            $table->string('category', 32)->nullable();
            $table->enum('media_type', ['video', 'photo'])->default('photo');
            $table->string('media_path', 500)->nullable();
            $table->string('poster_path', 500)->nullable();
            $table->string('alt', 255)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('sort_order');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slides');
    }
};
