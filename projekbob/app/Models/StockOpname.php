<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockOpname extends Model
{
    use HasFactory;

    protected $fillable = [
        'opname_number',
        'outlet_id',
        'user_id',
        'opname_date',
        'status',
        'notes'
    ];

    protected $casts = [
        'opname_date' => 'datetime',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function stockOpnameItems()
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public static function generateOpnameNumber()
    {
        $timestamp = now()->format('YmdHis');
        $microseconds = substr(microtime(), 2, 6);
        
        return 'SO' . $timestamp . $microseconds;
    }
}
