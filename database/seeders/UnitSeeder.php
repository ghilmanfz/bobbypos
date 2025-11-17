<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            ['name' => 'Pieces', 'symbol' => 'pcs', 'is_active' => true],
            ['name' => 'Kilogram', 'symbol' => 'kg', 'is_active' => true],
            ['name' => 'Gram', 'symbol' => 'g', 'is_active' => true],
            ['name' => 'Liter', 'symbol' => 'L', 'is_active' => true],
            ['name' => 'Mililiter', 'symbol' => 'ml', 'is_active' => true],
            ['name' => 'Box', 'symbol' => 'box', 'is_active' => true],
            ['name' => 'Pack', 'symbol' => 'pack', 'is_active' => true],
            ['name' => 'Meter', 'symbol' => 'm', 'is_active' => true],
        ];

        foreach ($units as $unit) {
            \App\Models\Unit::create($unit);
        }
    }
}
