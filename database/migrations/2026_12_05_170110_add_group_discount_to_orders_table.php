<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Coordinator integration (2026-12-05): persist the user-group discount
// computed server-side by OrderPricing so orders keep an auditable record
// of it. BE-EXPAND added the pricing; this migration adds the column.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedInteger('group_discount')->default(0)->after('promo_discount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('group_discount');
        });
    }
};
