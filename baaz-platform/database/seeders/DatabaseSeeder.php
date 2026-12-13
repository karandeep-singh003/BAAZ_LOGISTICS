<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Full demo dataset: php artisan migrate:fresh --seed
 * Replace the demo content from the admin panel (or edit these seeders) when a real client comes in.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CompanySeeder::class,
            ServicesSeeder::class,
            IndustriesSeeder::class,
            NetworkSeeder::class,
            OperationsSeeder::class,
            PeopleSeeder::class,
            InternalTeamSeeder::class,
        ]);
    }
}
