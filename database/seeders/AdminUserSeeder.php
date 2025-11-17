<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        $admin = \App\Models\User::updateOrCreate(
            ['email' => 'admin@pos.com'],
            [
                'name' => 'Admin POS',
                'email' => 'admin@pos.com',
                'password' => bcrypt('admin123'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        // Create super admin role if doesn't exist
        $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super-admin']);
        $kasirRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'kasir']);
        
        // Assign role to admin
        $admin->assignRole($adminRole);

        // Create sample cashier user
        $outlet = \App\Models\Outlet::first(); // Get first outlet
        
        $kasir = \App\Models\User::updateOrCreate(
            ['email' => 'kasir@pos.com'],
            [
                'name' => 'Kasir Toko',
                'email' => 'kasir@pos.com',
                'password' => bcrypt('kasir123'),
                'email_verified_at' => now(),
                'outlet_id' => $outlet ? $outlet->id : null,
                'is_active' => true,
            ]
        );
        
        // Assign kasir role
        $kasir->assignRole($kasirRole);

        echo "Admin user created/updated successfully!\n";
        echo "Email: admin@pos.com\n";
        echo "Password: admin123\n\n";
        echo "Kasir user created/updated successfully!\n";
        echo "Email: kasir@pos.com\n";
        echo "Password: kasir123\n";
    }
}
