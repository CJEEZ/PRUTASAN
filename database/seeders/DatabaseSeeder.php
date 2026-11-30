<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Run the application's database seeders.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run the custom seeders
        $this->call([
            ProductSeeder::class,
        ]);
    }
}
