<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Trip;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = Review::with(['user', 'trip', 'booking'])
            ->when($request->trip_id, fn($q) => $q->where('trip_id', $request->trip_id))
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return response()->json($reviews);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'booking_id' => 'required|exists:bookings,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
            'photos' => 'nullable|array',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['status'] = 'pending';

        $review = Review::create($validated);

        return response()->json($review->load(['trip', 'user']), 201);
    }

    public function show(Review $review)
    {
        $review->load(['user', 'trip', 'booking']);
        return response()->json($review);
    }

    public function update(Request $request, Review $review)
    {
        if ($review->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'rating' => 'sometimes|integer|min:1|max:5',
            'comment' => 'nullable|string',
            'photos' => 'nullable|array',
        ]);

        $review->update($validated);

        return response()->json($review);
    }

    public function destroy(Review $review)
    {
        if ($review->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $review->delete();
        return response()->json(null, 204);
    }

    public function approve(Review $review)
    {
        $review->update(['status' => 'approved']);
        return response()->json(['message' => 'Review approved', 'review' => $review]);
    }

    public function reject(Review $review)
    {
        $review->update(['status' => 'rejected']);
        return response()->json(['message' => 'Review rejected', 'review' => $review]);
    }

    public function byTrip(Trip $trip)
    {
        $reviews = $trip->reviews()
            ->where('status', 'approved')
            ->with('user')
            ->latest()
            ->paginate(15);

        $averageRating = $trip->reviews()->where('status', 'approved')->avg('rating');
        $totalReviews = $trip->reviews()->where('status', 'approved')->count();

        return response()->json([
            'average_rating' => round($averageRating, 1),
            'total_reviews' => $totalReviews,
            'reviews' => $reviews,
        ]);
    }
}
