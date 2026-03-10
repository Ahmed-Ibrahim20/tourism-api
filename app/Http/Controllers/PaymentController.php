<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\UserWallet;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::with(['user', 'booking'])
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->gateway, fn($q) => $q->where('payment_gateway', $request->gateway))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return response()->json($payments);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'payment_gateway' => 'required|in:visa,mastercard,cash,instapay,fawry,wallet',
            'amount' => 'required|numeric|min:0',
        ]);

        $booking = Booking::findOrFail($validated['booking_id']);

        if ($booking->payment && in_array($booking->payment->status, ['success', 'pending'])) {
            return response()->json(['message' => 'Payment already exists for this booking'], 400);
        }

        $transactionId = 'TXN_' . strtoupper(Str::random(12));

        $payment = Payment::create([
            'user_id' => auth()->id(),
            'booking_id' => $validated['booking_id'],
            'amount' => $validated['amount'],
            'payment_gateway' => $validated['payment_gateway'],
            'transaction_id' => $transactionId,
            'status' => 'pending',
        ]);

        if ($validated['payment_gateway'] === 'wallet') {
            return $this->processWalletPayment($payment, $booking);
        }

        return response()->json([
            'message' => 'Payment initiated',
            'payment' => $payment,
            'redirect_url' => $this->getPaymentGatewayUrl($payment),
        ], 201);
    }

    public function show(Payment $payment)
    {
        $payment->load(['user', 'booking.trip']);
        return response()->json($payment);
    }

    public function callback(Request $request, string $gateway)
    {
        $validated = $request->validate([
            'transaction_id' => 'required|string',
            'status' => 'required|in:success,failed',
        ]);

        $payment = Payment::where('transaction_id', $validated['transaction_id'])->firstOrFail();

        if ($validated['status'] === 'success') {
            $payment->update([
                'status' => 'success',
                'paid_at' => now(),
                'payment_details' => $request->except(['transaction_id', 'status']),
            ]);

            $payment->booking->update(['status' => 'Confirmed']);
            $this->createNotification($payment->booking->user_id, 'Payment Successful', 'Your payment has been processed successfully.', $payment->booking_id);
        } else {
            $payment->update([
                'status' => 'failed',
                'payment_details' => $request->except(['transaction_id', 'status']),
            ]);
        }

        return response()->json(['message' => 'Payment status updated', 'payment' => $payment]);
    }

    public function refund(Request $request, Payment $payment)
    {
        if ($payment->status !== 'success') {
            return response()->json(['message' => 'Only successful payments can be refunded'], 400);
        }

        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:0|max:' . $payment->amount,
            'reason' => 'required|string',
        ]);

        $refundAmount = $validated['amount'] ?? $payment->amount;

        $payment->update(['status' => 'refunded']);
        $payment->booking->update(['status' => 'Cancelled']);

        if ($payment->payment_gateway === 'wallet') {
            $wallet = UserWallet::firstOrCreate(['user_id' => $payment->user_id], ['balance' => 0]);
            $wallet->credit($refundAmount, 'Refund for booking #' . $payment->booking_id, 'REFUND_' . Str::random(8), $payment->booking_id);
        }

        $this->createNotification($payment->user_id, 'Payment Refunded', 'A refund of ' . $refundAmount . ' has been processed.', $payment->booking_id);

        return response()->json(['message' => 'Payment refunded successfully']);
    }

    private function processWalletPayment(Payment $payment, Booking $booking)
    {
        $wallet = UserWallet::firstOrCreate(['user_id' => auth()->id()], ['balance' => 0]);

        if ($wallet->balance < $payment->amount) {
            $payment->update(['status' => 'failed']);
            return response()->json(['message' => 'Insufficient wallet balance'], 400);
        }

        $wallet->debit($payment->amount, 'Payment for booking #' . $booking->id, $payment->transaction_id, $booking->id);

        $payment->update([
            'status' => 'success',
            'paid_at' => now(),
        ]);

        $booking->update(['status' => 'Confirmed']);

        $this->createNotification(auth()->id(), 'Payment Successful', 'Your wallet payment was successful.', $booking->id);

        return response()->json([
            'message' => 'Payment successful',
            'payment' => $payment->fresh(),
            'wallet_balance' => $wallet->fresh()->balance,
        ], 201);
    }

    private function getPaymentGatewayUrl(Payment $payment): string
    {
        $baseUrls = [
            'visa' => config('payment.visa.url', 'https://secure.paymentgateway.com/visa'),
            'mastercard' => config('payment.mastercard.url', 'https://secure.paymentgateway.com/mastercard'),
            'instapay' => config('payment.instapay.url', 'https://api.instapay.dev/pay'),
            'fawry' => config('payment.fawry.url', 'https://atfawry.com/pay'),
        ];

        return ($baseUrls[$payment->payment_gateway] ?? '') . '?txn=' . $payment->transaction_id;
    }

    private function createNotification(int $userId, string $title, string $message, ?int $bookingId = null): void
    {
        \App\Models\Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => 'payment',
            'action_url' => $bookingId ? '/bookings/' . $bookingId : null,
            'data' => ['booking_id' => $bookingId],
        ]);
    }
}
