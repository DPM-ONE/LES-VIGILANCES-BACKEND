<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Géographie — ordre obligatoire (FK enchaînées)
            DepartementSeeder::class,
            DistrictSeeder::class,
            CommuneSeeder::class,
            ArrondissementSeeder::class,

            // Utilisateurs par rôle
            UserSeeder::class,
        ]);
    }
}
