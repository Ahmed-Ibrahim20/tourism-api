<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $wishlists = Wishlist::with(['trip.destination', 'trip.reviews'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate($request->per_page ?? 20);

        return response()->json($wishlists);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'trip_id' => 'required|exists:trips,id',
        ]);

        $exists = Wishlist::where('user_id', auth()->id())
            ->where('trip_id', $validated['trip_id'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Trip already in wishlist'], 400);
        }

        $wishlist = Wishlist::create([
            'user_id' => auth()->id(),
            'trip_id' => $validated['trip_id'],
        ]);

        return response()->json($wishlist->load('trip'), 201);
    }

    public function destroy(Wishlist $wishlist)
    {
        if ($wishlist->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $wishlist->delete();
        return response()->json(null, 204);
    }

    public function check(Trip $trip)
    {
        $exists = Wishlist::where('user_id', auth()->id())
            ->where('trip_id', $trip->id)
            ->exists();

        return response()->json(['in_wishlist' => $exists]);
    }

    public function toggle(Request $request, Trip $trip)
    {
        $wishlist = Wishlist::where('user_id', auth()->id())
            ->where('trip_id', $trip->id)
            ->first();

        if ($wishlist) {
            $wishlist->delete();
            return response()->json(['message' => 'Removed from wishlist', 'in_wishlist' => false]);
        }

        Wishlist::create([
            'user_id' => auth()->id(),
            'trip_id' => $trip->id,
        ]);

        return response()->json(['message' => 'Added to wishlist', 'in_wishlist' => true], 201);
    }
}
