<?php

namespace App\Http\Controllers;

use App\Models\UserWallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show()
    {
        $wallet = UserWallet::firstOrCreate(
            ['user_id' => auth()->id()],
            ['balance' => 0, 'total_earned' => 0, 'total_spent' => 0]
        );

        $wallet->load(['transactions' => fn($q) => $q->latest()->limit(10)]);

        return response()->json($wallet);
    }

    public function transactions(Request $request)
    {
        $transactions = WalletTransaction::where('user_id', auth()->id())
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return response()->json($transactions);
    }

    public function addFunds(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:10|max:10000',
            'payment_method' => 'required|in:visa,mastercard,instapay,fawry',
        ]);

        $wallet = UserWallet::firstOrCreate(
            ['user_id' => auth()->id()],
            ['balance' => 0, 'total_earned' => 0, 'total_spent' => 0]
        );

        $transaction = $wallet->credit(
            $validated['amount'],
            'Wallet top-up via ' . $validated['payment_method'],
            'WALLET_TOPUP_' . uniqid()
        );

        return response()->json([
            'message' => 'Funds added successfully',
            'transaction' => $transaction,
            'wallet_balance' => $wallet->fresh()->balance,
        ], 201);
    }

    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'recipient_email' => 'required|email|exists:users,email',
            'amount' => 'required|numeric|min:1',
            'note' => 'nullable|string',
        ]);

        $senderWallet = UserWallet::firstOrCreate(
            ['user_id' => auth()->id()],
            ['balance' => 0, 'total_earned' => 0, 'total_spent' => 0]
        );

        if ($senderWallet->balance < $validated['amount']) {
            return response()->json(['message' => 'Insufficient balance'], 400);
        }

        $recipient = \App\Models\User::where('email', $validated['recipient_email'])->first();
        $recipientWallet = UserWallet::firstOrCreate(
            ['user_id' => $recipient->id],
            ['balance' => 0, 'total_earned' => 0, 'total_spent' => 0]
        );

        $reference = 'TRANSFER_' . uniqid();

        $senderWallet->debit(
            $validated['amount'],
            'Transfer to ' . $recipient->name . ($validated['note'] ? ': ' . $validated['note'] : ''),
            $reference
        );

        $recipientWallet->credit(
            $validated['amount'],
            'Transfer from ' . auth()->user()->name,
            $reference
        );

        return response()->json([
            'message' => 'Transfer successful',
            'sender_balance' => $senderWallet->fresh()->balance,
            'amount_transferred' => $validated['amount'],
        ]);
    }
}
