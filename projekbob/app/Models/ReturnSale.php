<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnSale extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_number',
        'sale_id',
        'outlet_id',
        'user_id',
        'return_date',
        'type',
        'refund_amount',
        'status',
        'notes'
    ];

    protected $casts = [
        'return_date' => 'datetime',
        'refund_amount' => 'decimal:2',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function returnItems()
    {
        return $this->hasMany(ReturnItem::class);
    }

    public static function generateReturnNumber()
    {
        $timestamp = now()->format('YmdHis');
        $microseconds = substr(microtime(), 2, 6);
        
        return 'RET' . $timestamp . $microseconds;
    }
}
