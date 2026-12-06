<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Blog posts (SCHEMA.md §21). id is the frontend string slug (b1…b6);
     * date_fa is a plain Jalali string as authored, never converted.
     */
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->string('slug', 191)->unique();
            $table->string('title', 255);
            $table->string('category', 191);
            $table->string('date_fa', 32);
            $table->string('excerpt', 1000);
            $table->json('body');
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index('category');
            $table->index('is_published');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
