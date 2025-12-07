<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;

class ProductTestSeeder extends Seeder
{
    public function run()
    {
        // Create sample categories
        $electronics = Category::firstOrCreate(['name' => 'Elektronik'], [
            'description' => 'Produk elektronik',
            'is_active' => true,
        ]);

        $food = Category::firstOrCreate(['name' => 'Makanan'], [
            'description' => 'Produk makanan',
            'is_active' => true,
        ]);

        // Create sample units
        $pcs = Unit::firstOrCreate(['name' => 'Pcs'], [
            'symbol' => 'pcs',
            'is_active' => true,
        ]);

        $kg = Unit::firstOrCreate(['name' => 'Kilogram'], [
            'symbol' => 'kg',
            'is_active' => true,
        ]);

        // Create sample products with low stock
        $products = [
            [
                'name' => 'Smartphone Samsung A54',
                'sku' => 'SAM-A54-001',
                'barcode' => '1234567890123',
                'description' => 'Samsung Galaxy A54 256GB',
                'category_id' => $electronics->id,
                'unit_id' => $pcs->id,
                'purchase_price' => 4000000,
                'wholesale_price' => 4500000,
                'retail_price' => 5000000,
                'current_stock' => 2, // Low stock
                'min_stock' => 5,
                'track_stock' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Laptop ASUS X515',
                'sku' => 'ASUS-X515-001',
                'barcode' => '1234567890124',
                'description' => 'ASUS X515 Intel i5 8GB 512GB',
                'category_id' => $electronics->id,
                'unit_id' => $pcs->id,
                'purchase_price' => 7000000,
                'wholesale_price' => 7500000,
                'retail_price' => 8000000,
                'current_stock' => 1, // Low stock
                'min_stock' => 3,
                'track_stock' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Beras Premium 5kg',
                'sku' => 'RICE-PREM-5KG',
                'barcode' => '1234567890125',
                'description' => 'Beras premium kualitas terbaik',
                'category_id' => $food->id,
                'unit_id' => $kg->id,
                'purchase_price' => 65000,
                'wholesale_price' => 70000,
                'retail_price' => 75000,
                'current_stock' => 10, // Good stock
                'min_stock' => 5,
                'track_stock' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Minyak Goreng 1L',
                'sku' => 'OIL-1L-001',
                'barcode' => '1234567890126',
                'description' => 'Minyak goreng kemasan 1 liter',
                'category_id' => $food->id,
                'unit_id' => $pcs->id,
                'purchase_price' => 15000,
                'wholesale_price' => 17000,
                'retail_price' => 20000,
                'current_stock' => 3, // Low stock
                'min_stock' => 10,
                'track_stock' => true,
                'is_active' => true,
            ],
        ];

        foreach ($products as $productData) {
            Product::firstOrCreate([
                'sku' => $productData['sku']
            ], $productData);
        }

        echo "Sample products created successfully!\n";
    }
}