<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'trip_id',
        'transportation_id',
        'travel_class',
        'seats_booked',
        'price_total',
        'wallet_discount_used',
        'final_paid',
        'status',
        'booking_date',
        'travel_date',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'travel_date' => 'date',
        'price_total' => 'decimal:2',
        'wallet_discount_used' => 'decimal:2',
        'final_paid' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function transportation()
    {
        return $this->belongsTo(Transportation::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
