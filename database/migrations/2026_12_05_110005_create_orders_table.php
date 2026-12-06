<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Orders (SCHEMA.md §15). Guest orders have user_id NULL. */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 64)->default('ثبت شده');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('items_discount')->default(0);
            $table->string('promo_code', 32)->nullable();
            $table->unsignedBigInteger('promo_discount')->default(0);
            $table->unsignedBigInteger('shipping');
            $table->unsignedBigInteger('payable');
            $table->string('customer_name', 191);
            $table->string('customer_mobile', 11);
            $table->string('province', 191);
            $table->string('city', 191);
            $table->string('address', 1000);
            $table->string('postal_code', 10)->nullable();
            $table->string('delivery_slot', 191);
            $table->timestamps();

            $table->index('user_id');
            $table->index('customer_mobile');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
