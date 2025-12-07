<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles
        $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super-admin']);
        $cashierRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'kasir']);

        // Create permissions
        $permissions = [
            // Product management
            'view_products',
            'create_products',
            'edit_products',
            'delete_products',
            
            // Category management
            'view_categories',
            'create_categories',
            'edit_categories',
            'delete_categories',
            
            // Customer management
            'view_customers',
            'create_customers',
            'edit_customers',
            'delete_customers',
            
            // Sales management
            'view_sales',
            'create_sales',
            'edit_sales',
            'delete_sales',
            
            // User management
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',
            
            // Outlet management
            'view_outlets',
            'create_outlets',
            'edit_outlets',
            'delete_outlets',
            
            // Reports
            'view_reports',
            
            // POS access
            'access_pos',
        ];

        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permission]);
        }

        // Assign all permissions to admin
        $adminRole->syncPermissions($permissions);

        // Assign limited permissions to cashier
        $cashierPermissions = [
            'view_products',
            'view_customers',
            'create_customers',
            'edit_customers',
            'view_sales',
            'create_sales',
            'access_pos',
        ];
        $cashierRole->syncPermissions($cashierPermissions);

        echo "Roles and permissions created successfully!\n";
    }
}
