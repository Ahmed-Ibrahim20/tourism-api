<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'trip' => new TripResource($this->whenLoaded('trip')),
            'transportation' => $this->whenLoaded('transportation'),
            'travel_class' => $this->travel_class,
            'seats_booked' => $this->seats_booked,
            'price_total' => (float) $this->price_total,
            'wallet_discount_used' => (float) $this->wallet_discount_used,
            'final_paid' => (float) $this->final_paid,
            'status' => $this->status,
            'booking_date' => $this->booking_date?->format('Y-m-d'),
            'travel_date' => $this->travel_date?->format('Y-m-d'),
            'payment' => new PaymentResource($this->whenLoaded('payment')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
