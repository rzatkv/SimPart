<?php

namespace Database\Seeders;

use App\Models\TicketDepartment;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Default ticket departments.
     *
     * FOLLOW-UP: the exact rond.ir department names were NOT recorded
     * during the panel inspection — these four are sensible defaults.
     * Reza should confirm/rename them (edit the seeder + re-seed, or
     * update the rows directly in the DB).
     */
    public function run(): void
    {
        $departments = [
            ['name' => 'پشتیبانی فنی', 'slug' => 'technical'],
            ['name' => 'امور مالی', 'slug' => 'finance'],
            ['name' => 'فروش و سفارش‌ها', 'slug' => 'sales'],
            ['name' => 'عمومی', 'slug' => 'general'],
        ];

        foreach ($departments as $department) {
            TicketDepartment::updateOrCreate(
                ['slug' => $department['slug']],
                ['name' => $department['name'], 'is_active' => true],
            );
        }
    }
}
