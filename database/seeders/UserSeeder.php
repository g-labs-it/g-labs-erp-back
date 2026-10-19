<?php

namespace Database\Seeders;

use App\Constants\UserConstant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@glabs.lk'],
            [
                'name' => 'Admin',
                'password' => Hash::make('123123'),
                'role' => UserConstant::SUPER_ADMIN,
                'status' => UserConstant::STATUS_APPROVED,
            ]
        );

        $user->assignRole(UserConstant::SUPER_ADMIN);
    }
}
