<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->superAdmin()->create();
        User::factory()->validateur()->create();
        User::factory()->agent()->create();
    }
}
