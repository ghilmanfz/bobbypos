<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'description',
        'category_id',
        'unit_id',
        'package_quantity',
        'purchase_price',
        'wholesale_price',
        'retail_price',
        'current_stock',
        'min_stock',
        'image',
        'track_stock',
        'is_active'
    ];

    protected $casts = [
        'package_quantity' => 'decimal:3',
        'purchase_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'retail_price' => 'decimal:2',
        'track_stock' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Calculate actual stock reduction based on package quantity
     * Example: Beras 5kg (package_quantity = 5) -> buying 1 reduces stock by 5
     */
    public function calculateStockReduction($quantity = 1)
    {
        return $quantity * $this->package_quantity;
    }

    /**
     * Get display name with package info
     */
    public function getDisplayNameAttribute()
    {
        if ($this->package_quantity != 1) {
            return $this->name . ' (' . $this->package_quantity . ' ' . $this->unit->name . ')';
        }
        return $this->name;
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock()
    {
        return $this->current_stock <= $this->min_stock;
    }
    
    /**
     * Get the image URL with fallback for Windows storage link issues
     */
    public function getImageUrlAttribute()
    {
        if (!$this->image) {
            return null;
        }
        
        return storage_url($this->image);
    }
    
    /**
     * Sync image file to public storage after save
     */
    protected static function booted()
    {
        static::saved(function ($product) {
            if ($product->image) {
                sync_storage_file($product->image);
            }
        });
    }
}
