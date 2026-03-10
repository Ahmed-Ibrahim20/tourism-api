<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'destination' => new DestinationResource($this->whenLoaded('destination')),
            'duration_days' => $this->duration_days,
            'base_price' => (float) $this->base_price,
            'trip_type' => $this->trip_type,
            'season' => $this->season,
            'seats_total' => $this->seats_total,
            'seats_available' => $this->seats_available,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'trip_days' => TripDayResource::collection($this->whenLoaded('tripDays')),
            'average_rating' => $this->when(isset($this->average_rating), $this->average_rating),
            'reviews_count' => $this->when(isset($this->reviews_count), $this->reviews_count),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
