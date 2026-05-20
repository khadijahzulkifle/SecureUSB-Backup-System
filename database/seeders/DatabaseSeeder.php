<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'email'    => 'admin@secureusb.local',
                'password' => Hash::make('Admin@1234!'),
                'role'     => 'admin',
            ]
        );

        // Demo staff account
        User::firstOrCreate(
            ['username' => 'staff01'],
            [
                'email'    => 'staff01@secureusb.local',
                'password' => Hash::make('Staff@1234!'),
                'role'     => 'staff',
            ]
        );
    }
}
