<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Demo admin accounts (staging only — never seed these on a real
     * host without changing the passwords). Idempotent via updateOrCreate.
     */
    public function run(): void
    {
        $admins = [
            ['name' => 'مدیر کل', 'email' => 'admin@simpart.local', 'password' => 'admin1234', 'role' => 'admin'],
            ['name' => 'مدیر', 'email' => 'manager@simpart.local', 'password' => 'manager1234', 'role' => 'manager'],
            ['name' => 'پشتیبان', 'email' => 'support@simpart.local', 'password' => 'support1234', 'role' => 'support'],
            ['name' => 'بیننده', 'email' => 'viewer@simpart.local', 'password' => 'viewer1234', 'role' => 'viewer'],
        ];

        foreach ($admins as $admin) {
            Admin::updateOrCreate(
                ['email' => $admin['email']],
                [
                    'name' => $admin['name'],
                    'password' => Hash::make($admin['password']),
                    'role' => $admin['role'],
                    'is_active' => true,
                ],
            );
        }
    }
}
