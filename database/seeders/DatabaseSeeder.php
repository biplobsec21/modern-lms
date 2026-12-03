<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Model events stay on: models fill their public identifiers and
     * organization guards in them.
     */
    public function run(): void
    {
        // Demo accounts for every user type. Does nothing unless DEMO_MODE is on.
        $this->call(DemoUserSeeder::class);
    }
}
