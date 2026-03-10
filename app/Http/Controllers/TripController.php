<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use Illuminate\Http\Request;

class TripController extends Controller
{
    public function index(Request $request)
    {
        $trips = Trip::with(['destination', 'tripDays', 'categories'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->when($request->destination_id, fn($q) => $q->where('destination_id', $request->destination_id))
            ->when($request->city, fn($q) => $q->whereHas('destination', fn($dq) => $dq->where('city', 'like', '%' . $request->city . '%')))
            ->when($request->trip_type, fn($q) => $q->where('trip_type', $request->trip_type))
            ->when($request->season, fn($q) => $q->where('season', $request->season))
            ->when($request->min_price, fn($q) => $q->where('base_price', '>=', $request->min_price))
            ->when($request->max_price, fn($q) => $q->where('base_price', '<=', $request->max_price))
            ->when($request->duration, fn($q) => $q->where('duration_days', $request->duration))
            ->when($request->available, fn($q) => $q->where('seats_available', '>', 0))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($sq) use ($request) {
                    $sq->where('name', 'like', '%' . $request->search . '%')
                        ->orWhereHas('destination', fn($dq) => $dq->where('name', 'like', '%' . $request->search . '%')
                            ->orWhere('city', 'like', '%' . $request->search . '%'));
                });
            })
            ->when($request->category_id, fn($q) => $q->whereHas('categories', fn($cq) => $cq->where('categories.id', $request->category_id)))
            ->when($request->sort_by, function ($q) use ($request) {
                $sortOrder = $request->sort_order === 'desc' ? 'desc' : 'asc';
                $q->orderBy($request->sort_by, $sortOrder);
            }, fn($q) => $q->latest())
            ->paginate($request->per_page ?? 15);

        return response()->json($trips);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'destination_id' => 'required|exists:destinations,id',
            'name' => 'required|string|max:255',
            'duration_days' => 'required|integer|min:1',
            'base_price' => 'required|numeric|min:0',
            'trip_type' => 'required|string|max:50',
            'season' => 'required|string|max:50',
            'seats_total' => 'required|integer|min:1',
            'seats_available' => 'required|integer|min:0|lte:seats_total',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
        ]);

        $trip = Trip::create($validated);

        if (!empty($validated['category_ids'])) {
            $trip->categories()->attach($validated['category_ids']);
        }

        return response()->json($trip->load('categories'), 201);
    }

    public function show(Trip $trip)
    {
        $trip->load(['destination', 'tripDays', 'categories', 'reviews.user']);
        $trip->average_rating = $trip->reviews()->avg('rating');
        $trip->reviews_count = $trip->reviews()->count();

        return response()->json($trip);
    }

    public function update(Request $request, Trip $trip)
    {
        $validated = $request->validate([
            'destination_id' => 'sometimes|exists:destinations,id',
            'name' => 'sometimes|string|max:255',
            'duration_days' => 'sometimes|integer|min:1',
            'base_price' => 'sometimes|numeric|min:0',
            'trip_type' => 'sometimes|string|max:50',
            'season' => 'sometimes|string|max:50',
            'seats_total' => 'sometimes|integer|min:1',
            'seats_available' => 'sometimes|integer|min:0|lte:seats_total',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
        ]);

        $trip->update($validated);

        if (isset($validated['category_ids'])) {
            $trip->categories()->sync($validated['category_ids']);
        }

        return response()->json($trip->load('categories'));
    }

    public function destroy(Trip $trip)
    {
        $trip->delete();
        return response()->json(null, 204);
    }

    public function availableDates(Trip $trip)
    {
        $dates = [];
        $startDate = now()->addDays(7);
        $endDate = now()->addMonths(6);

        for ($date = $startDate->copy(); $date <= $endDate; $date->addWeek()) {
            if ($trip->seats_available > 0) {
                $dates[] = [
                    'date' => $date->format('Y-m-d'),
                    'available_seats' => $trip->seats_available,
                    'price' => $trip->base_price,
                ];
            }
        }

        return response()->json(['trip_id' => $trip->id, 'available_dates' => $dates]);
    }
}
