<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DivisionSeeder::class,
            MenuSeeder::class,
            RoleSeeder::class,
            RoleIntronSeeder::class,
            UserSeeder::class,
        ]);
    }
}
