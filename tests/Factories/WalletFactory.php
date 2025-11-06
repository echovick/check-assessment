<?php

namespace Tests\Factories;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wallet>
 */
final class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition(): array
    {
        return [
            'user_id' => UserFactory::new(),
            'balance' => 0.00,
        ];
    }

    public function withBalance(float $balance): self
    {
        return $this->state([
            'balance' => $balance,
        ]);
    }

    public function forUser(User $user): self
    {
        return $this->state([
            'user_id' => $user->id,
        ]);
    }
}
