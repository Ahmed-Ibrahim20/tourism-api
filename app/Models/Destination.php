<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Destination extends Model
{
    use HasFactory;
    public function trips(){
        return $this->hasMany(Trip::class);
    }

    //////////////////////////////////////
    protected $fillable = [
        'name',
        'city',
        'type',
        'image',
        'description',
        'best_season',
    ];
}
