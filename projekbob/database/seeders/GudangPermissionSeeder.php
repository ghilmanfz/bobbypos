<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class GudangPermissionSeeder extends Seeder
{
    public function run()
    {
        // Create permissions for warehouse user
        $permissions = [
            // Stock Transfer permissions
            'view_stock_transfer',
            'create_stock_transfer',
            'edit_stock_transfer',
            'delete_stock_transfer',
            
            // Outlet permissions
            'view_outlet',
            
            // Product permissions (read only for monitoring)
            'view_product',
            
            // Stock Movement permissions
            'view_stock_movement',
            'create_stock_movement',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create gudang role
        $gudangRole = Role::firstOrCreate(['name' => 'gudang']);

        // Assign permissions to gudang role
        $gudangRole->syncPermissions([
            'view_stock_transfer',
            'create_stock_transfer',
            'edit_stock_transfer',
            'view_outlet',
            'view_product',
            'view_stock_movement',
            'create_stock_movement',
        ]);

        // Update admin role to have all permissions
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $adminRole->syncPermissions(Permission::all());

        echo "Gudang permissions and role created successfully!\n";
    }
}