<?php

namespace Database\Seeders;

use App\Constants\UserConstant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // User
            'view user',
            'create user',
            'edit user',
            'delete user',

            // Access Control
            'view role',
            'create role',
            'edit role',
            'delete role',
            'view permission',
            'create permission',
            'edit permission',
            'delete permission',

            // Activity Log
            'view activity log',

            // Dashboard
            'view dashboard'
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create default roles
        Role::firstOrCreate(['name' => UserConstant::SUPER_ADMIN]);
        Role::firstOrCreate(['name' => UserConstant::ADMIN]);
        $role = Role::firstOrCreate(['name' => UserConstant::MANAGER]);
        Role::firstOrCreate(['name' => UserConstant::USER]);

        $role->givePermissionTo(Permission::all());

        $user = User::firstOrCreate(
            ['email' => 'manager@glabs.lk'],
            [
                'name' => 'Manager',
                'password' => Hash::make('123123'),
                'role' => $role->name,
                'status' => UserConstant::STATUS_APPROVED,
            ]
        );

        $user->assignRole($role);
    }
}
