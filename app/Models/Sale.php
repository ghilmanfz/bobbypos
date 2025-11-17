<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'outlet_id',
        'user_id',
        'subtotal',
        'discount_amount',
        'customer_discount_amount',
        'manual_discount_amount',
        'customer_discount_percentage',
        'manual_discount_percentage',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'change_amount',
        'status',
        'notes',
        'sale_date',
        'is_settled',
        'settled_at',
        'settled_by',
        'settlement_notes'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'customer_discount_amount' => 'decimal:2',
        'manual_discount_amount' => 'decimal:2',
        'customer_discount_percentage' => 'decimal:2',
        'manual_discount_percentage' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'sale_date' => 'datetime',
        'is_settled' => 'boolean',
        'settled_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function settledBy()
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public static function generateInvoiceNumber()
    {
        // Gunakan timestamp yang sangat presisi untuk memastikan uniqueness
        $timestamp = now()->format('YmdHis'); // YYYYMMDDHHMMSS
        $microseconds = substr(microtime(), 2, 6); // 6 digit mikrodetik
        
        $invoiceNumber = 'INV' . $timestamp . $microseconds;
        
        return $invoiceNumber;
    }
}
