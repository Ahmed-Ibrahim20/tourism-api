<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $promotions = Promotion::withCount('trips')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->active, fn($q) => $q->where('status', 'active')
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>=', now()))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return response()->json($promotions);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:promotions',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'discount_type' => 'required|in:percentage,fixed_amount',
            'discount_value' => 'required|numeric|min:0',
            'min_booking_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
            'usage_limit' => 'nullable|integer|min:1',
            'trip_ids' => 'nullable|array',
            'trip_ids.*' => 'exists:trips,id',
        ]);

        $promotion = Promotion::create($validated);

        if (!empty($validated['trip_ids'])) {
            $promotion->trips()->attach($validated['trip_ids']);
        }

        return response()->json($promotion->load('trips'), 201);
    }

    public function show(Promotion $promotion)
    {
        $promotion->load(['trips.destination']);
        $promotion->is_valid = $promotion->isValid();

        return response()->json($promotion);
    }

    public function update(Request $request, Promotion $promotion)
    {
        $validated = $request->validate([
            'code' => 'sometimes|string|max:50|unique:promotions,code,' . $promotion->id,
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'discount_type' => 'sometimes|in:percentage,fixed_amount',
            'discount_value' => 'sometimes|numeric|min:0',
            'min_booking_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'starts_at' => 'sometimes|date',
            'ends_at' => 'sometimes|date|after:starts_at',
            'usage_limit' => 'nullable|integer|min:1',
            'trip_ids' => 'nullable|array',
            'trip_ids.*' => 'exists:trips,id',
        ]);

        $promotion->update($validated);

        if (isset($validated['trip_ids'])) {
            $promotion->trips()->sync($validated['trip_ids']);
        }

        return response()->json($promotion->load('trips'));
    }

    public function destroy(Promotion $promotion)
    {
        $promotion->delete();
        return response()->json(null, 204);
    }

    public function validateCode(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'amount' => 'required|numeric|min:0',
        ]);

        $promotion = Promotion::where('code', $validated['code'])->first();

        if (!$promotion) {
            return response()->json(['valid' => false, 'message' => 'Invalid promotion code'], 404);
        }

        if (!$promotion->isValid()) {
            return response()->json(['valid' => false, 'message' => 'Promotion code is expired or inactive'], 400);
        }

        $discount = $promotion->calculateDiscount($validated['amount']);

        return response()->json([
            'valid' => true,
            'promotion' => $promotion,
            'discount_amount' => $discount,
            'final_amount' => $validated['amount'] - $discount,
        ]);
    }

    public function apply(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'booking_id' => 'required|exists:bookings,id',
        ]);

        $promotion = Promotion::where('code', $validated['code'])->firstOrFail();

        if (!$promotion->isValid()) {
            return response()->json(['message' => 'Invalid or expired promotion code'], 400);
        }

        $promotion->increment('usage_count');

        return response()->json(['message' => 'Promotion applied successfully', 'promotion' => $promotion]);
    }
}
