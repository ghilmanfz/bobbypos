<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Makanan', 'description' => 'Makanan dan cemilan', 'is_active' => true],
            ['name' => 'Minuman', 'description' => 'Minuman segar dan berkarbonasi', 'is_active' => true],
            ['name' => 'Elektronik', 'description' => 'Barang elektronik dan gadget', 'is_active' => true],
            ['name' => 'Pakaian', 'description' => 'Pakaian dan aksesoris', 'is_active' => true],
            ['name' => 'Kesehatan', 'description' => 'Produk kesehatan dan kecantikan', 'is_active' => true],
            ['name' => 'Kebutuhan Rumah', 'description' => 'Perlengkapan rumah tangga', 'is_active' => true],
        ];

        foreach ($categories as $category) {
            \App\Models\Category::create($category);
        }
    }
}
