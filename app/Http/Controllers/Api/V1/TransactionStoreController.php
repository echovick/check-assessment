<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Transaction\CreateTransactionAction;
use App\Http\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

final class TransactionStoreController
{
    use ApiResponse;
    public function __invoke(TransactionStoreRequest $request, CreateTransactionAction $createAction): JsonResponse
    {
        try {
            $transaction = $createAction->execute(
                userId: $request->user()->id,
                type: $request->input('type'),
                amount: $request->input('amount'),
                description: $request->input('description')
            );

            return $this->createdResponse([
                'transaction' => [
                    'id' => $transaction->id,
                    'type' => $transaction->type,
                    'amount' => $transaction->amount,
                    'description' => $transaction->description,
                    'reference' => $transaction->reference,
                    'balance_before' => $transaction->balance_before,
                    'balance_after' => $transaction->balance_after,
                    'created_at' => $transaction->created_at,
                ],
            ], 'Transaction created successfully');
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }
}
