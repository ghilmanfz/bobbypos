<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Outlet;
use App\Models\User;
use Carbon\Carbon;

class SalesTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $outlet = Outlet::first();
        $customer = Customer::first();
        $user = User::first();
        $products = Product::take(5)->get();

        // Check if required data exists
        if (!$outlet || !$user || $products->count() == 0) {
            $this->command->info('Required data not found. Please run basic seeders first.');
            return;
        }

        // Create sales for the last 30 days
        for ($i = 0; $i < 30; $i++) {
            $date = Carbon::now()->subDays($i);
            
            // Create 1-5 sales per day
            $salesCount = rand(1, 5);
            
            for ($j = 0; $j < $salesCount; $j++) {
                // Generate unique invoice number
                $invoiceNumber = 'TST' . $date->format('Ymd') . str_pad(($j + 1 + rand(100, 999)), 4, '0', STR_PAD_LEFT);
                $sale = Sale::create([
                    'invoice_number' => $invoiceNumber,
                    'customer_id' => $customer ? (rand(0, 1) ? $customer->id : null) : null,
                    'outlet_id' => $outlet->id,
                    'user_id' => $user->id,
                    'subtotal' => 0,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'total_amount' => 0,
                    'paid_amount' => 0,
                    'change_amount' => 0,
                    'status' => 'completed',
                    'notes' => 'Sample sale data',
                    'sale_date' => $date->setTime(rand(8, 20), rand(0, 59), rand(0, 59)),
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                $subtotal = 0;
                
                // Add 1-3 items per sale
                $itemCount = rand(1, 3);
                for ($k = 0; $k < $itemCount; $k++) {
                    $product = $products->random();
                    $quantity = rand(1, 3);
                    $unitPrice = $product->selling_price ?? 50000; // Default price if null
                    $totalPrice = $quantity * $unitPrice;
                    
                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'discount_amount' => 0,
                        'total_price' => $totalPrice,
                    ]);
                    
                    $subtotal += $totalPrice;
                }
                
                $taxAmount = $subtotal * 0.11; // 11% tax
                $totalAmount = $subtotal + $taxAmount;
                
                // Update sale totals
                $sale->update([
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $totalAmount,
                ]);
                
                // Create payment
                Payment::create([
                    'sale_id' => $sale->id,
                    'payment_method' => collect(['cash', 'qris', 'ewallet', 'card'])->random(),
                    'amount' => $totalAmount,
                    'reference_number' => null,
                    'notes' => null,
                ]);
            }
        }
    }
}
