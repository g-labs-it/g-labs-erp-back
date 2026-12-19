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

            // Tenant
            'view tenant',
            'create tenant',
            'edit tenant',
            'delete tenant',

            // Customer
            'view customer',
            'create customer',
            'edit customer',
            'delete customer',

            // Catalogue
            'view product category',
            'create product category',
            'edit product category',
            'delete product category',
            'view product',
            'create product',
            'edit product',
            'delete product',
            'view stock movement',
            'create stock movement',

            // Order
            'view order',
            'create order',
            'edit order',
            'update order status',
            'delete order',
            'create order payment',
            'delete order payment',

            // Invoice
            'view invoice',
            'create invoice',

            // Quotation
            'view quotation',
            'create quotation',
            'edit quotation',
            'delete quotation',

            // Raw Material
            'view raw material',
            'create raw material',
            'edit raw material',
            'delete raw material',
            'create raw material movement',
            'view raw material category',
            'create raw material category',
            'edit raw material category',
            'delete raw material category',

            // Recipe
            'view recipe',
            'create recipe',
            'edit recipe',
            'delete recipe',

            // Cost Type
            'view cost type',
            'create cost type',
            'edit cost type',
            'delete cost type',
            'view customization',
            'create customization',
            'edit customization',
            'delete customization',

            // Production Order
            'view production order',
            'create production order',
            'edit production order',
            'update production order status',
            'delete production order',

            // Supplier Bill (bills for suppliers' production steps)
            'view supplier bill',
            'create supplier bill',
            'edit supplier bill',
            'delete supplier bill',
            'create supplier bill payment',
            'delete supplier bill payment',

            // Expense (business expenses) and its categories
            'view expense',
            'create expense',
            'edit expense',
            'delete expense',
            'view expense category',
            'create expense category',
            'edit expense category',
            'delete expense category',

            // Reports (profit, product profit, money out, stock value)
            'view profit report',

            // Supplier
            'view supplier',
            'create supplier',
            'edit supplier',
            'delete supplier',

            // Purchase
            'view purchase',
            'create purchase',
            'edit purchase',
            'update purchase status',
            'delete purchase',
            'create purchase payment',
            'delete purchase payment',

            // Business Settings
            'view tenant setting',
            'edit tenant setting',
            'view tenant integration',
            'create tenant integration',
            'edit tenant integration',
            'delete tenant integration',

            // WhatsApp
            'view whatsapp conversation',
            'reply whatsapp conversation',
            'view whatsapp setting',
            'edit whatsapp setting',

            // Dashboard
            'view dashboard',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Platform roles
        Role::firstOrCreate(['name' => UserConstant::SUPER_ADMIN]);
        $role = Role::firstOrCreate(['name' => UserConstant::ADMIN]);
        $role->syncPermissions(Permission::all());

        // Tenant roles - roles and permissions are shared across tenants, so tenant roles
        // never get platform-only permissions (tenants, role/permission management)
        Role::firstOrCreate(['name' => UserConstant::OWNER])->syncPermissions([
            'view user',
            'create user',
            'edit user',
            'delete user',
            'view role',
            'view customer',
            'create customer',
            'edit customer',
            'delete customer',
            'view product category',
            'create product category',
            'edit product category',
            'delete product category',
            'view product',
            'create product',
            'edit product',
            'delete product',
            'view stock movement',
            'create stock movement',
            'view raw material',
            'create raw material',
            'edit raw material',
            'delete raw material',
            'create raw material movement',
            'view raw material category',
            'create raw material category',
            'edit raw material category',
            'delete raw material category',
            'view recipe',
            'create recipe',
            'edit recipe',
            'delete recipe',
            'view production order',
            'create production order',
            'edit production order',
            'update production order status',
            'delete production order',

            // Supplier Bill (bills for suppliers' production steps)
            'view supplier bill',
            'create supplier bill',
            'edit supplier bill',
            'delete supplier bill',
            'create supplier bill payment',
            'delete supplier bill payment',
            'view expense',
            'create expense',
            'edit expense',
            'delete expense',
            'view expense category',
            'create expense category',
            'edit expense category',
            'delete expense category',
            'view profit report',
            'view cost type',
            'create cost type',
            'edit cost type',
            'delete cost type',
            'view customization',
            'create customization',
            'edit customization',
            'delete customization',
            'view order',
            'create order',
            'edit order',
            'update order status',
            'delete order',
            'create order payment',
            'delete order payment',
            'view invoice',
            'create invoice',
            'view quotation',
            'create quotation',
            'edit quotation',
            'delete quotation',
            'view supplier',
            'create supplier',
            'edit supplier',
            'delete supplier',
            'view purchase',
            'create purchase',
            'edit purchase',
            'update purchase status',
            'delete purchase',
            'create purchase payment',
            'delete purchase payment',
            'view tenant setting',
            'edit tenant setting',
            'view tenant integration',
            'create tenant integration',
            'edit tenant integration',
            'delete tenant integration',
            'view whatsapp conversation',
            'reply whatsapp conversation',
            'view whatsapp setting',
            'edit whatsapp setting',
            'view dashboard',
        ]);
        Role::firstOrCreate(['name' => UserConstant::MANAGER])->syncPermissions([
            'view user',
            'view customer',
            'create customer',
            'edit customer',
            'view product category',
            'create product category',
            'edit product category',
            'view product',
            'create product',
            'edit product',
            'view stock movement',
            'create stock movement',
            'view raw material',
            'create raw material',
            'edit raw material',
            'create raw material movement',
            'view raw material category',
            'create raw material category',
            'edit raw material category',
            'view recipe',
            'create recipe',
            'edit recipe',
            'view production order',
            'create production order',
            'edit production order',
            'update production order status',
            'view supplier bill',
            'create supplier bill',
            'edit supplier bill',
            'create supplier bill payment',
            'view expense',
            'create expense',
            'edit expense',
            'view expense category',
            'create expense category',
            'edit expense category',
            'view cost type',
            'create cost type',
            'edit cost type',
            'view customization',
            'create customization',
            'edit customization',
            'view order',
            'create order',
            'edit order',
            'update order status',
            'create order payment',
            'delete order payment',
            'view invoice',
            'create invoice',
            'view quotation',
            'create quotation',
            'edit quotation',
            'delete quotation',
            'view supplier',
            'create supplier',
            'edit supplier',
            'view purchase',
            'create purchase',
            'edit purchase',
            'update purchase status',
            'create purchase payment',
            'view tenant setting',
            'view whatsapp conversation',
            'reply whatsapp conversation',
            'view whatsapp setting',
            'view dashboard',
        ]);
        Role::firstOrCreate(['name' => UserConstant::STAFF])->syncPermissions([
            'view customer',
            'create customer',
            'edit customer',
            'view product category',
            'view product',
            'view stock movement',
            'view raw material',
            'view recipe',
            'view production order',
            'view cost type',
            'view customization',
            'view order',
            'create order',
            'edit order',
            'update order status',
            'create order payment',
            'view invoice',
            'create invoice',
            'view quotation',
            'create quotation',
            'edit quotation',
            'view whatsapp conversation',
            'reply whatsapp conversation',
            'view dashboard',
        ]);

        $user = User::firstOrCreate(
            ['email' => 'manager@glabs.lk'],
            [
                'name' => 'Manager',
                'password' => Hash::make('123123'),
                'role' => $role->name,
                'status' => UserConstant::STATUS_APPROVED,
            ]
        );

        // Platform staff - no tenant_id
        $user->role = $role->name;
        $user->save();
        $user->syncRoles([$role]);
    }
}
