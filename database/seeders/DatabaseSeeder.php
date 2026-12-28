<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Reference data only. The web installer creates the first admin and settings.
     */
    public function run(): void
    {
        $this->call(AirportSeeder::class);
    }
}
