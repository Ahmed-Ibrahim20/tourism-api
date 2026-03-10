<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Promotion;
use App\Models\Trip;
use App\Models\UserWallet;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::with(['trip.destination', 'transportation', 'user', 'payment'])
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->trip_id, fn($q) => $q->where('trip_id', $request->trip_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->travel_date_from, fn($q) => $q->where('travel_date', '>=', $request->travel_date_from))
            ->when($request->travel_date_to, fn($q) => $q->where('travel_date', '<=', $request->travel_date_to))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return response()->json($bookings);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'transportation_id' => 'required|exists:transportations,id',
            'travel_class' => 'required|string|max:50',
            'seats_booked' => 'required|integer|min:1',
            'travel_date' => 'required|date|after_or_equal:today',
            'promotion_code' => 'nullable|string|exists:promotions,code',
            'use_wallet_balance' => 'nullable|boolean',
        ]);

        $trip = Trip::findOrFail($validated['trip_id']);

        if ($trip->seats_available < $validated['seats_booked']) {
            return response()->json(['message' => 'Not enough seats available'], 400);
        }

        $priceTotal = $trip->base_price * $validated['seats_booked'];
        $discount = 0;

        if (!empty($validated['promotion_code'])) {
            $promotion = Promotion::where('code', $validated['promotion_code'])->first();
            if ($promotion && $promotion->isValid()) {
                $discount = $promotion->calculateDiscount($priceTotal);
                $promotion->increment('usage_count');
            }
        }

        $walletDiscount = 0;
        if (!empty($validated['use_wallet_balance'])) {
            $wallet = UserWallet::firstOrCreate(['user_id' => auth()->id()], ['balance' => 0]);
            $maxWalletDiscount = min($wallet->balance, $priceTotal - $discount);
            $walletDiscount = $maxWalletDiscount;

            if ($walletDiscount > 0) {
                $wallet->debit($walletDiscount, 'Booking discount for trip: ' . $trip->name);
            }
        }

        $finalPaid = $priceTotal - $discount - $walletDiscount;

        $booking = Booking::create([
            'user_id' => auth()->id(),
            'trip_id' => $validated['trip_id'],
            'transportation_id' => $validated['transportation_id'],
            'travel_class' => $validated['travel_class'],
            'seats_booked' => $validated['seats_booked'],
            'price_total' => $priceTotal,
            'wallet_discount_used' => $walletDiscount,
            'final_paid' => $finalPaid,
            'status' => 'Pending',
            'booking_date' => now(),
            'travel_date' => $validated['travel_date'],
        ]);

        $trip->decrement('seats_available', $validated['seats_booked']);

        $this->createNotification(auth()->id(), 'Booking Created', 'Your booking #' . $booking->id . ' has been created successfully.', $booking->id);

        return response()->json([
            'booking' => $booking->load(['trip', 'transportation']),
            'price_breakdown' => [
                'base_price' => $trip->base_price,
                'seats' => $validated['seats_booked'],
                'subtotal' => $priceTotal,
                'promotion_discount' => $discount,
                'wallet_discount' => $walletDiscount,
                'final_amount' => $finalPaid,
            ],
        ], 201);
    }

    public function show(Booking $booking)
    {
        $booking->load(['trip.destination', 'transportation', 'user', 'payment', 'reviews']);
        return response()->json($booking);
    }

    public function update(Request $request, Booking $booking)
    {
        if ($booking->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'travel_class' => 'sometimes|string|max:50',
            'travel_date' => 'sometimes|date|after_or_equal:today',
            'status' => 'sometimes|in:Pending,Confirmed,Cancelled,Completed',
        ]);

        $booking->update($validated);

        return response()->json($booking->load(['trip', 'transportation']));
    }

    public function destroy(Booking $booking)
    {
        if ($booking->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($booking->status === 'Completed') {
            return response()->json(['message' => 'Cannot cancel completed booking'], 400);
        }

        if (in_array($booking->status, ['Pending', 'Confirmed'])) {
            $booking->trip->increment('seats_available', $booking->seats_booked);

            if ($booking->wallet_discount_used > 0) {
                $wallet = UserWallet::firstOrCreate(['user_id' => $booking->user_id], ['balance' => 0]);
                $wallet->credit($booking->wallet_discount_used, 'Refund for cancelled booking #' . $booking->id, 'REFUND_' . uniqid(), $booking->id);
            }
        }

        $booking->update(['status' => 'Cancelled']);

        $this->createNotification($booking->user_id, 'Booking Cancelled', 'Your booking #' . $booking->id . ' has been cancelled.', $booking->id);

        return response()->json(['message' => 'Booking cancelled successfully']);
    }

    public function myBookings(Request $request)
    {
        $bookings = Booking::with(['trip.destination', 'transportation', 'payment'])
            ->where('user_id', auth()->id())
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return response()->json($bookings);
    }

    public function confirm(Booking $booking)
    {
        if ($booking->status !== 'Pending') {
            return response()->json(['message' => 'Only pending bookings can be confirmed'], 400);
        }

        $booking->update(['status' => 'Confirmed']);

        $this->createNotification($booking->user_id, 'Booking Confirmed', 'Your booking #' . $booking->id . ' has been confirmed!', $booking->id);

        return response()->json(['message' => 'Booking confirmed', 'booking' => $booking]);
    }

    private function createNotification(int $userId, string $title, string $message, ?int $bookingId = null): void
    {
        \App\Models\Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => 'booking',
            'action_url' => $bookingId ? '/bookings/' . $bookingId : null,
            'data' => ['booking_id' => $bookingId],
        ]);
    }
}
