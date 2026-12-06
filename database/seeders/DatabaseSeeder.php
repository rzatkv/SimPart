<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Order is FK-safe: catalog first, then order meta, then content.
     * (CatalogSeeder and OrderMetaSeeder are owned by the other agents;
     * this seeder requires them to exist before `migrate --seed` runs.)
     */
    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            OrderMetaSeeder::class,
            ContentSeeder::class,
            AdminSeeder::class,
            UserGroupSeeder::class,
        ]);
    }
}
