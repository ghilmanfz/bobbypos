<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'outlet_id',
        'type',
        'quantity',
        'stock_before',
        'stock_after',
        'reference',
        'notes'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public static function recordMovement($productId, $outletId, $type, $itemQuantity, $reference = null, $notes = null)
    {
        $product = Product::find($productId);
        $stockBefore = $product->current_stock;
        
        // Calculate actual stock change based on package quantity
        // itemQuantity = jumlah item yang dibeli (misal: 2 beras 5kg)
        // actualStockChange = itemQuantity * package_quantity (misal: 2 * 5 = 10 kg)
        $actualStockChange = $itemQuantity * $product->package_quantity;
        
        // Update stock based on movement type
        switch ($type) {
            case 'in':
            case 'adjustment':
                $product->current_stock += $actualStockChange;
                break;
            case 'out':
                $product->current_stock -= $actualStockChange;
                break;
        }
        
        $product->save();
        
        // Record movement (store both item quantity and actual stock change)
        return static::create([
            'product_id' => $productId,
            'outlet_id' => $outletId,
            'type' => $type,
            'quantity' => $actualStockChange, // Store actual stock change
            'stock_before' => $stockBefore,
            'stock_after' => $product->current_stock,
            'reference' => $reference,
            'notes' => $notes . " (Items: {$itemQuantity}, Package: {$product->package_quantity} {$product->unit->name})"
        ]);
    }
}
