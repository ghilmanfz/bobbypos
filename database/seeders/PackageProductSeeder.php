<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;

class PackageProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan unit sudah ada
        $unitKg = Unit::firstOrCreate(['name' => 'Kilogram', 'symbol' => 'kg']);
        $unitLiter = Unit::firstOrCreate(['name' => 'Liter', 'symbol' => 'ltr']);
        $unitPcs = Unit::firstOrCreate(['name' => 'Pieces', 'symbol' => 'pcs']);
        
        // Pastikan kategori sudah ada
        $categoryFood = Category::firstOrCreate(['name' => 'Food & Beverage']);
        $categoryStationery = Category::firstOrCreate(['name' => 'Stationery']);

        // Contoh produk dengan package quantity berbeda
        $products = [
            // Beras dalam kemasan 5kg
            [
                'name' => 'Beras Premium 5kg',
                'sku' => 'BERAS-5KG-001',
                'barcode' => '9876543210001',
                'description' => 'Beras premium kualitas terbaik kemasan 5kg',
                'category_id' => $categoryFood->id,
                'unit_id' => $unitKg->id,
                'package_quantity' => 5.0, // 1 item = 5 kg
                'purchase_price' => 45000,
                'wholesale_price' => 50000,
                'retail_price' => 55000,
                'current_stock' => 100, // 100 kg total stock
                'min_stock' => 20,
                'track_stock' => true,
                'is_active' => true,
            ],
            
            // Beras dalam kemasan 25kg
            [
                'name' => 'Beras Premium 25kg',
                'sku' => 'BERAS-25KG-001',
                'barcode' => '9876543210002',
                'description' => 'Beras premium kualitas terbaik kemasan 25kg',
                'category_id' => $categoryFood->id,
                'unit_id' => $unitKg->id,
                'package_quantity' => 25.0, // 1 item = 25 kg
                'purchase_price' => 200000,
                'wholesale_price' => 220000,
                'retail_price' => 240000,
                'current_stock' => 200, // 200 kg total stock
                'min_stock' => 50,
                'track_stock' => true,
                'is_active' => true,
            ],
            
            // Minyak goreng dalam kemasan 2 liter
            [
                'name' => 'Minyak Goreng 2L',
                'sku' => 'MINYAK-2L-001',
                'barcode' => '9876543210003',
                'description' => 'Minyak goreng berkualitas kemasan 2 liter',
                'category_id' => $categoryFood->id,
                'unit_id' => $unitLiter->id,
                'package_quantity' => 2.0, // 1 item = 2 liter
                'purchase_price' => 28000,
                'wholesale_price' => 30000,
                'retail_price' => 32000,
                'current_stock' => 50, // 50 liter total stock
                'min_stock' => 10,
                'track_stock' => true,
                'is_active' => true,
            ],
            
            // Pensil satuan
            [
                'name' => 'Pensil 2B',
                'sku' => 'PENSIL-2B-001',
                'barcode' => '9876543210004',
                'description' => 'Pensil 2B kualitas bagus',
                'category_id' => $categoryStationery->id,
                'unit_id' => $unitPcs->id,
                'package_quantity' => 1.0, // 1 item = 1 pcs
                'purchase_price' => 2000,
                'wholesale_price' => 2500,
                'retail_price' => 3000,
                'current_stock' => 100, // 100 pcs total stock
                'min_stock' => 20,
                'track_stock' => true,
                'is_active' => true,
            ],
            
            // Pensil dalam pak 12 pcs
            [
                'name' => 'Pensil 2B (Pack 12)',
                'sku' => 'PENSIL-2B-PACK12',
                'barcode' => '9876543210005',
                'description' => 'Pensil 2B kualitas bagus per pack 12 pcs',
                'category_id' => $categoryStationery->id,
                'unit_id' => $unitPcs->id,
                'package_quantity' => 12.0, // 1 item = 12 pcs
                'purchase_price' => 20000,
                'wholesale_price' => 25000,
                'retail_price' => 30000,
                'current_stock' => 120, // 120 pcs total stock
                'min_stock' => 24,
                'track_stock' => true,
                'is_active' => true,
            ],
        ];

        foreach ($products as $productData) {
            Product::updateOrCreate(
                ['sku' => $productData['sku']],
                $productData
            );
        }

        $this->command->info('Sample products with package quantities created successfully!');
    }
}
