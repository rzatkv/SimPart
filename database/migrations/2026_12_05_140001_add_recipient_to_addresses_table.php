<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Recipient name/mobile on saved addresses — the panel's address book
     * carries recipient info (panel.js), so the backend stores it too.
     * Nullable: older addresses (checkout inline) have no recipient.
     */
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table): void {
            $table->string('recipient_name', 191)->nullable()->after('label');
            $table->string('recipient_mobile', 20)->nullable()->after('recipient_name');
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table): void {
            $table->dropColumn(['recipient_name', 'recipient_mobile']);
        });
    }
};
