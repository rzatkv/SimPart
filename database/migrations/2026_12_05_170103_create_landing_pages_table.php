<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Landing pages (صفحات فرود): admin-built pages made of blocks.
     * blocks is a JSON array of {type, props}; the allowed block types
     * are enforced by the Form Request allowlist, not by the DB.
     */
    public function up(): void
    {
        Schema::create('landing_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->string('title', 255);
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->json('blocks')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_pages');
    }
};
