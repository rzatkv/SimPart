<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Telegram-style active sessions (2026-12-06).
     *
     * Table is `active_sessions` — NOT `sessions`: the framework's own
     * `sessions` table (database session driver) already exists in
     * 0001_01_01_000000_create_users_table.php.
     *
     * Only the SHA-256 hash of the issued token is stored here, never
     * the raw token. `personal_access_token_id` links the session to
     * its Sanctum `personal_access_tokens` row so termination can
     * delete the token (Sanctum then 401s it) and the "live" check can
     * verify the token row still exists / has not expired.
     */
    public function up(): void
    {
        Schema::create('active_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('sessionable_type');
            $table->unsignedBigInteger('sessionable_id');
            $table->unsignedBigInteger('personal_access_token_id')->nullable()->index();
            $table->string('token_hash', 64)->unique();
            $table->string('device');
            $table->string('platform');
            $table->string('ip_address')->nullable();
            $table->string('location')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('logged_in_at');
            $table->timestamp('last_active_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['sessionable_type', 'sessionable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('active_sessions');
    }
};
