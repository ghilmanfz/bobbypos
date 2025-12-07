<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OutletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $outlets = [
            [
                'name' => 'Toko Utama',
                'address' => 'Jl. Raya No. 123, Jakarta',
                'phone' => '021-12345678',
                'email' => 'utama@pos.com',
                'tax_rate' => 11.00, // PPN 11%
                'is_active' => true
            ],
            [
                'name' => 'Cabang Mall',
                'address' => 'Mall Central Lt. 2 No. 45, Jakarta',
                'phone' => '021-87654321',
                'email' => 'mall@pos.com',
                'tax_rate' => 11.00,
                'is_active' => true
            ],
        ];

        foreach ($outlets as $outlet) {
            \App\Models\Outlet::create($outlet);
        }
    }
}
