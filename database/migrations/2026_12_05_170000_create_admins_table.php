<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin accounts for the SimPart admin panel (staging only).
     * Roles: admin (مدیر کل) / manager (مدیر) / support (پشتیبان) /
     * viewer (بیننده). dashboard_layout stores the per-admin dashboard
     * widget layout (show/hide, order, S/M/L sizes) as JSON.
     */
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'manager', 'support', 'viewer'])->default('viewer');
            $table->boolean('is_active')->default(true);
            $table->json('dashboard_layout')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('role');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
