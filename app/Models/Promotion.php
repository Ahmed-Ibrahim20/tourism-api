<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'title',
        'description',
        'discount_type',
        'discount_value',
        'min_booking_amount',
        'max_discount_amount',
        'starts_at',
        'ends_at',
        'usage_limit',
        'usage_count',
        'status',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_booking_amount' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'usage_count' => 'integer',
        'usage_limit' => 'integer',
    ];

    public function trips()
    {
        return $this->belongsToMany(Trip::class, 'promotion_trip');
    }

    public function isValid(): bool
    {
        return $this->status === 'active' &&
            $this->starts_at <= now() &&
            $this->ends_at >= now() &&
            ($this->usage_limit === null || $this->usage_count < $this->usage_limit);
    }

    public function calculateDiscount(float $amount): float
    {
        if (!$this->isValid() || $amount < $this->min_booking_amount) {
            return 0;
        }

        $discount = $this->discount_type === 'percentage'
            ? ($amount * $this->discount_value / 100)
            : $this->discount_value;

        if ($this->max_discount_amount !== null && $discount > $this->max_discount_amount) {
            return (float) $this->max_discount_amount;
        }

        return (float) $discount;
    }
}
