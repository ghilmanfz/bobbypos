<?php

namespace App\Filament\Resources\StockOpnameResource\Pages;

use App\Filament\Resources\StockOpnameResource;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Resources\Pages\CreateRecord;

class CreateStockOpname extends CreateRecord
{
    protected static string $resource = StockOpnameResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();
        $data['outlet_id'] = $data['outlet_id'] ?? 1;
        
        return $data;
    }
    
    protected function afterCreate(): void
    {
        // Update stock after opname is completed
        $opname = $this->record;
        
        // Only update stock if status is completed
        if ($opname->status === 'completed') {
            foreach ($opname->stockOpnameItems as $item) {
                $product = Product::find($item->product_id);
                
                if ($product && $product->track_stock && $item->difference != 0) {
                    $stockBefore = $product->current_stock;
                    
                    // Adjust stock based on physical count
                    $product->current_stock = $item->physical_stock;
                    $product->save();
                    
                    // Record stock movement
                    StockMovement::create([
                        'product_id' => $product->id,
                        'outlet_id' => $opname->outlet_id,
                        'type' => 'adjustment',
                        'reference_type' => 'stock_opname',
                        'reference_id' => $opname->id,
                        'quantity' => $item->difference,
                        'stock_before' => $stockBefore,
                        'stock_after' => $product->current_stock,
                        'notes' => 'Stock Opname: ' . $opname->opname_number . ' - ' . $item->adjustment_type,
                        'user_id' => auth()->id(),
                    ]);
                }
            }
        }
    }
}
