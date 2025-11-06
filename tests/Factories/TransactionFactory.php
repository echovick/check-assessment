<?php

namespace Tests\Factories;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaction>
 */
final class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'wallet_id' => WalletFactory::new(),
            'type' => Transaction::TYPE_CREDIT,
            'amount' => $this->faker->randomFloat(2, 1, 1000),
            'description' => $this->faker->sentence(),
            'reference' => 'TXN-' . strtoupper(Str::random(16)),
            'balance_before' => 0.00,
            'balance_after' => 0.00,
        ];
    }

    public function credit(): self
    {
        return $this->state([
            'type' => Transaction::TYPE_CREDIT,
        ]);
    }

    public function debit(): self
    {
        return $this->state([
            'type' => Transaction::TYPE_DEBIT,
        ]);
    }

    public function forWallet(Wallet $wallet): self
    {
        return $this->state([
            'wallet_id' => $wallet->id,
        ]);
    }
}
