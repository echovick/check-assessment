<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class TransactionStoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([Transaction::TYPE_CREDIT, Transaction::TYPE_DEBIT])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
