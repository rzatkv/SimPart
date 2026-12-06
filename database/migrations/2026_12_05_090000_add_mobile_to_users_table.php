<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the rond.ir registration fields to users.
     *
     * No foreign keys here: the location columns (province_id / city_id)
     * live in the later 130000 migration, which must run after the orders
     * agent's 1100xx tables (provinces / cities) exist.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('mobile', 11)->unique()->after('name');
            $table->string('family')->nullable()->after('name');
            $table->string('national_code', 10)->nullable()->after('family');
            $table->enum('account_type', ['individual', 'legal'])->default('individual')->after('national_code');
            $table->string('company_name')->nullable()->after('account_type');
            $table->string('company_national_id', 20)->nullable()->after('company_name');
            $table->string('representative_name')->nullable()->after('company_national_id');
            $table->string('representative_family')->nullable()->after('representative_name');
            $table->string('representative_national_code', 10)->nullable()->after('representative_family');
        });

        // Email is optional on rond.ir, but the base migration created it
        // NOT NULL. Make it nullable (raw ALTER: avoids doctrine/dbal).
        DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(191) NULL');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'mobile',
                'family',
                'national_code',
                'account_type',
                'company_name',
                'company_national_id',
                'representative_name',
                'representative_family',
                'representative_national_code',
            ]);
        });

        DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(191) NOT NULL');
    }
};
