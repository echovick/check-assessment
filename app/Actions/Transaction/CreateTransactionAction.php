<?php

namespace App\Actions\Transaction;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class CreateTransactionAction
{
    public function execute(int $userId, string $type, float $amount, ?string $description = null): Transaction
    {
        return DB::transaction(function () use ($userId, $type, $amount, $description): Transaction {
            // Lock the wallet row to prevent concurrent modifications
            $wallet = Wallet::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            $balanceBefore = $wallet->balance;

            // Validate transaction based on type
            if ($type === Transaction::TYPE_DEBIT) {
                if ($balanceBefore < $amount) {
                    throw new \RuntimeException('Insufficient balance');
                }
                $balanceAfter = $balanceBefore - $amount;
            } else {
                $balanceAfter = $balanceBefore + $amount;
            }

            // Update wallet balance
            $wallet->balance = $balanceAfter;
            $wallet->save();

            // Create transaction record
            $transaction = new Transaction();
            $transaction->wallet_id = $wallet->id;
            $transaction->type = $type;
            $transaction->amount = $amount;
            $transaction->description = $description;
            $transaction->reference = $this->generateReference();
            $transaction->balance_before = $balanceBefore;
            $transaction->balance_after = $balanceAfter;
            $transaction->save();

            return $transaction;
        });
    }

    private function generateReference(): string
    {
        return 'TXN-' . strtoupper(Str::random(16));
    }
}
