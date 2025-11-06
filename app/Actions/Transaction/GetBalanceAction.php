<?php

namespace App\Actions\Transaction;

use App\Models\Wallet;

final readonly class GetBalanceAction
{
    public function execute(int $userId): array
    {
        $wallet = Wallet::query()
            ->where('user_id', $userId)
            ->firstOrFail();

        return [
            'balance' => $wallet->balance,
            'wallet_id' => $wallet->id,
            'last_updated' => $wallet->updated_at,
        ];
    }
}
