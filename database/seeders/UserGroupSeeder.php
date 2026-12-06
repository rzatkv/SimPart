<?php

namespace Database\Seeders;

use App\Models\UserGroup;
use Illuminate\Database\Seeder;

/**
 * Seeds the default user group («مشتریان عادی», 0% discount).
 * Idempotent via firstOrCreate — safe to run on every migrate --seed.
 * The coordinator wires this seeder into DatabaseSeeder at integration;
 * do NOT edit DatabaseSeeder.php from here.
 */
class UserGroupSeeder extends Seeder
{
    public function run(): void
    {
        UserGroup::firstOrCreate(
            ['is_default' => true],
            [
                'name' => 'مشتریان عادی',
                'description' => 'گروه پیش‌فرض همه مشتریان',
                'discount_percent' => 0,
            ]
        );
    }
}
