<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->warn('No user is seeded. Use php artisan wooperland:create-admin to set up an administrator.');
    }
}
