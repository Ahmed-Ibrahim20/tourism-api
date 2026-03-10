<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TripDay extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'day_number',
        'title',
        'description',
        'activities',
        'meals_included',
        'accommodation',
    ];

    protected $casts = [
        'activities' => 'array',
        'meals_included' => 'array',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }
}
