<?php

namespace App\Filament\Resources\ReturnSaleResource\Pages;

use App\Filament\Resources\ReturnSaleResource;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Payment;
use Filament\Resources\Pages\CreateRecord;

class CreateReturnSale extends CreateRecord
{
    protected static string $resource = ReturnSaleResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Calculate refund amount from return items
        $refundAmount = 0;
        if (isset($data['returnItems']) && is_array($data['returnItems'])) {
            foreach ($data['returnItems'] as $item) {
                $refundAmount += $item['total_price'] ?? 0;
            }
        }
        
        // Use calculated amount if type is refund
        if ($data['type'] === 'refund') {
            $data['refund_amount'] = $refundAmount;
        }
        
        $data['user_id'] = auth()->id();
        $data['outlet_id'] = $data['outlet_id'] ?? 1;
        
        return $data;
    }
    
    protected function afterCreate(): void
    {
        // Handle stock and refund after return is created
        $return = $this->record;
        
        // Only process if status is approved or completed
        if (in_array($return->status, ['approved', 'completed'])) {
            foreach ($return->returnItems as $item) {
                $product = Product::find($item->product_id);
                
                if ($product && $product->track_stock) {
                    $stockAddition = 0;
                    
                    // Only add back to stock if condition is good (dapat dijual kembali)
                    if ($item->condition === 'good') {
                        $stockAddition = $product->calculateStockReduction($item->quantity);
                        $product->current_stock += $stockAddition;
                        $product->save();
                        
                        $movementType = 'return_good';
                        $notes = 'Return (Good): ' . $return->return_number;
                    } else {
                        // Defective or damaged items do not go back to sellable stock
                        $movementType = 'return_' . $item->condition;
                        $notes = 'Return (' . ucfirst($item->condition) . '): ' . $return->return_number . ' - Not for resale';
                    }
                    
                    // Record stock movement for tracking
                    StockMovement::create([
                        'product_id' => $product->id,
                        'outlet_id' => $return->outlet_id,
                        'type' => $movementType,
                        'reference_type' => 'return_sale',
                        'reference_id' => $return->id,
                        'quantity' => $stockAddition,
                        'stock_before' => $product->current_stock - $stockAddition,
                        'stock_after' => $product->current_stock,
                        'notes' => $notes . ' | Condition: ' . $item->condition,
                        'user_id' => auth()->id(),
                    ]);
                }
            }
            
            // Create refund payment record if type is refund
            if ($return->type === 'refund' && $return->refund_amount > 0) {
                Payment::create([
                    'sale_id' => $return->sale_id,
                    'payment_method' => 'refund',
                    'amount' => -$return->refund_amount, // Negative amount for refund
                    'reference_number' => $return->return_number,
                    'notes' => 'Refund for return: ' . $return->return_number,
                ]);
            }
        }
    }
}
