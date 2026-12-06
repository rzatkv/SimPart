<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOTP secret for admin two-factor auth. totp_enabled_at is set on
     * the first successful code verification (setup alone does not
     * enable 2FA) and cleared on disable. The secret itself is stored
     * as base32; never expose it in an API response except the one-time
     * setup response that renders the QR code.
     */
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->string('totp_secret', 255)->nullable()->after('password');
            $table->timestamp('totp_enabled_at')->nullable()->after('totp_secret');
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->dropColumn(['totp_secret', 'totp_enabled_at']);
        });
    }
};
