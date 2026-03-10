<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trip extends Model
{
    use HasFactory;

    protected $fillable = [
        'destination_id',
        'name',
        'duration_days',
        'base_price',
        'trip_type',
        'season',
        'seats_total',
        'seats_available',
    ];

    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }

    public function tripDays()
    {
        return $this->hasMany(TripDay::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'trip_category');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function promotions()
    {
        return $this->belongsToMany(Promotion::class, 'promotion_trip');
    }
}
