<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'birth_date',
        'gender',
        'is_member',
        'loyalty_points',
        'member_discount',
        'is_active'
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_member' => 'boolean',
        'member_discount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function addLoyaltyPoints($points)
    {
        $this->loyalty_points += $points;
        $this->save();
    }

    public function redeemLoyaltyPoints($points)
    {
        if ($this->loyalty_points >= $points) {
            $this->loyalty_points -= $points;
            $this->save();
            return true;
        }
        return false;
    }
}
