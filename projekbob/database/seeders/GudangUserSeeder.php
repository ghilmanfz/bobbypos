<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Outlet;
use Illuminate\Support\Facades\Hash;

class GudangUserSeeder extends Seeder
{
    public function run()
    {
        // Create gudang user
        $gudangUser = User::firstOrCreate([
            'email' => 'gudang@example.com'
        ], [
            'name' => 'Manager Gudang',
            'password' => Hash::make('gudang123'),
        ]);

        $gudangUser->assignRole('gudang');

        // Create sample outlets
        $outlets = [
            [
                'name' => 'Outlet Pusat',
                'address' => 'Jl. Raya No. 1, Jakarta',
                'phone' => '021-12345678',
                'email' => 'pusat@example.com',
                'is_active' => true,
            ],
            [
                'name' => 'Outlet Cabang A',
                'address' => 'Jl. Merdeka No. 10, Bandung',
                'phone' => '022-87654321',
                'email' => 'cabanga@example.com',
                'is_active' => true,
            ],
            [
                'name' => 'Outlet Cabang B',
                'address' => 'Jl. Pahlawan No. 15, Surabaya',
                'phone' => '031-11223344',
                'email' => 'cabangb@example.com',
                'is_active' => true,
            ],
        ];

        foreach ($outlets as $outletData) {
            Outlet::firstOrCreate([
                'name' => $outletData['name']
            ], $outletData);
        }

        echo "Gudang user and outlets created successfully!\n";
        echo "Gudang Login: gudang@example.com / gudang123\n";
    }
}