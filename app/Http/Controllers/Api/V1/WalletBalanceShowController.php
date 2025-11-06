<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Transaction\GetBalanceAction;
use App\Http\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WalletBalanceShowController
{
    use ApiResponse;

    public function __invoke(Request $request, GetBalanceAction $getBalanceAction): JsonResponse
    {
        $balanceData = $getBalanceAction->execute($request->user()->id);

        return $this->successResponse([
            'balance' => $balanceData['balance'],
            'wallet_id' => $balanceData['wallet_id'],
            'last_updated' => $balanceData['last_updated'],
        ]);
    }
}
