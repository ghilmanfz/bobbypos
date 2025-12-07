<?php

namespace App\Filament\Resources\PurchaseResource\Pages;

use App\Filament\Resources\PurchaseResource;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchase extends CreateRecord
{
    protected static string $resource = PurchaseResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Calculate total from purchase items
        $total = 0;
        if (isset($data['purchaseItems']) && is_array($data['purchaseItems'])) {
            foreach ($data['purchaseItems'] as $item) {
                $total += $item['total_price'] ?? 0;
            }
        }
        
        $data['total_amount'] = $total;
        $data['user_id'] = auth()->id();
        $data['outlet_id'] = $data['outlet_id'] ?? 1;
        
        return $data;
    }
    
    protected function afterCreate(): void
    {
        // Update stock after purchase is created
        $purchase = $this->record;
        
        // Only update stock if status is completed
        if ($purchase->status === 'completed') {
            foreach ($purchase->purchaseItems as $item) {
                $product = Product::find($item->product_id);
                
                if ($product && $product->track_stock) {
                    // Add to stock
                    $stockAddition = $product->calculateStockReduction($item->quantity);
                    $product->current_stock += $stockAddition;
                    $product->save();
                    
                    // Record stock movement
                    StockMovement::create([
                        'product_id' => $product->id,
                        'outlet_id' => $purchase->outlet_id,
                        'type' => 'purchase',
                        'reference_type' => 'purchase',
                        'reference_id' => $purchase->id,
                        'quantity' => $stockAddition,
                        'stock_before' => $product->current_stock - $stockAddition,
                        'stock_after' => $product->current_stock,
                        'notes' => 'Purchase: ' . $purchase->purchase_number,
                        'user_id' => auth()->id(),
                    ]);
                }
            }
        }
    }
}
