<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_sale_id',
        'product_id',
        'quantity',
        'unit_price',
        'total_price',
        'reason',
        'condition',
        'notes'
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public function returnSale()
    {
        return $this->belongsTo(ReturnSale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
