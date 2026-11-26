<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@shop.test'],
            [
                'name' => 'Shop Owner (Admin)',
                'password' => 'password',
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@shop.test'],
            [
                'name' => 'Shop Attendant',
                'password' => 'password',
                'role' => 'attendant',
            ]
        );
    }
}
