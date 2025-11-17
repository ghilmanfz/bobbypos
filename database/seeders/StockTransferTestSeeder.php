<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\StockTransfer;
use App\Models\Product;
use App\Models\Outlet;
use App\Models\User;

class StockTransferTestSeeder extends Seeder
{
    public function run()
    {
        $gudangUser = User::where('email', 'gudang@example.com')->first();
        $adminUser = User::where('email', 'admin@example.com')->first();
        
        $outletPusat = Outlet::where('name', 'Outlet Pusat')->first();
        $outletCabangA = Outlet::where('name', 'Outlet Cabang A')->first();
        $outletCabangB = Outlet::where('name', 'Outlet Cabang B')->first();
        
        $smartphone = Product::where('sku', 'SAM-A54-001')->first();
        $laptop = Product::where('sku', 'ASUS-X515-001')->first();
        $minyak = Product::where('sku', 'OIL-1L-001')->first();

        if (!$gudangUser || !$outletPusat || !$smartphone) {
            echo "Required data not found. Please run other seeders first.\n";
            return;
        }

        $transfers = [
            [
                'transfer_number' => 'TRF' . now()->format('Ymd') . '0001',
                'from_outlet_id' => $outletPusat->id,
                'to_outlet_id' => $outletCabangA->id,
                'product_id' => $smartphone->id,
                'quantity' => 3,
                'notes' => 'Transfer smartphone untuk restok cabang A',
                'status' => 'pending',
                'requested_by' => $gudangUser->id,
            ],
            [
                'transfer_number' => 'TRF' . now()->format('Ymd') . '0002',
                'from_outlet_id' => $outletPusat->id,
                'to_outlet_id' => $outletCabangB->id,
                'product_id' => $laptop->id,
                'quantity' => 2,
                'notes' => 'Transfer laptop untuk cabang B',
                'status' => 'approved',
                'requested_by' => $gudangUser->id,
                'approved_by' => $adminUser ? $adminUser->id : null,
            ],
            [
                'transfer_number' => 'TRF' . now()->format('Ymd') . '0003',
                'from_outlet_id' => $outletCabangA->id,
                'to_outlet_id' => $outletCabangB->id,
                'product_id' => $minyak->id,
                'quantity' => 5,
                'notes' => 'Transfer minyak goreng antar cabang',
                'status' => 'completed',
                'requested_by' => $gudangUser->id,
                'approved_by' => $adminUser ? $adminUser->id : null,
                'transferred_at' => now()->subDays(1),
            ],
        ];

        foreach ($transfers as $transferData) {
            StockTransfer::create($transferData);
        }

        echo "Sample stock transfers created successfully!\n";
    }
}