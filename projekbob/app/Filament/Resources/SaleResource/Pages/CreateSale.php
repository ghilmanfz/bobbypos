<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Pages\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateSale extends CreateRecord
{
    protected static string $resource = SaleResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Calculate subtotal from sale items
        $subtotal = 0;
        if (isset($data['saleItems']) && is_array($data['saleItems'])) {
            foreach ($data['saleItems'] as $item) {
                $subtotal += ($item['total_price'] ?? 0) - ($item['discount_amount'] ?? 0);
            }
        }
        
        $data['subtotal'] = $subtotal;
        
        // Apply additional discount if any
        $discountAmount = $data['discount_amount'] ?? 0;
        
        // Calculate tax (11% of subtotal after discount)
        $taxableAmount = $subtotal - $discountAmount;
        $data['tax_amount'] = $taxableAmount * 0.11;
        
        // Calculate total
        $data['total_amount'] = $taxableAmount + $data['tax_amount'];
        
        // Set defaults
        $data['status'] = $data['status'] ?? 'completed';
        $data['paid_amount'] = $data['paid_amount'] ?? $data['total_amount'];
        $data['change_amount'] = $data['change_amount'] ?? 0;
        $data['sale_date'] = $data['sale_date'] ?? now();
        $data['user_id'] = auth()->id();
        $data['outlet_id'] = $data['outlet_id'] ?? 1;
        
        return $data;
    }
    
    protected function afterCreate(): void
    {
        // Update stock after sale is created
        $sale = $this->record;
        
        foreach ($sale->saleItems as $item) {
            $product = Product::find($item->product_id);
            
            if ($product && $product->track_stock) {
                // Reduce stock
                $stockReduction = $product->calculateStockReduction($item->quantity);
                $product->current_stock -= $stockReduction;
                $product->save();
                
                // Record stock movement
                StockMovement::create([
                    'product_id' => $product->id,
                    'outlet_id' => $sale->outlet_id,
                    'type' => 'sale',
                    'reference_type' => 'sale',
                    'reference_id' => $sale->id,
                    'quantity' => -$stockReduction,
                    'stock_before' => $product->current_stock + $stockReduction,
                    'stock_after' => $product->current_stock,
                    'notes' => 'Sale: ' . $sale->invoice_number,
                    'user_id' => auth()->id(),
                ]);
            }
        }
    }
}
