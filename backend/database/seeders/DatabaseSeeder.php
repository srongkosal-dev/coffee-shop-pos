<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed  → reference data + development demo data.
     */
    public function run(): void
    {
        $this->call([
            ReferenceDataSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
