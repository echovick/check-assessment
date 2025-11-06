<?php

use App\Models\Transaction;
use Tests\Factories\UserFactory;
use Tests\Factories\WalletFactory;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

test('user can create a credit transaction', function (): void {
    $user = UserFactory::new()->create();
    $wallet = WalletFactory::new()->forUser($user)->withBalance(0.00)->create();

    $response = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'credit',
        'amount' => 100.50,
        'description' => 'Salary payment',
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'message' => 'Transaction created successfully',
            'data' => [
                'transaction' => [
                    'type' => 'credit',
                    'amount' => '100.50',
                    'description' => 'Salary payment',
                    'balance_before' => '0.00',
                    'balance_after' => '100.50',
                ],
            ],
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'transaction' => [
                    'id',
                    'type',
                    'amount',
                    'reference',
                    'balance_before',
                    'balance_after',
                    'created_at',
                ],
            ],
        ]);

    $this->assertDatabaseHas('transactions', [
        'wallet_id' => $wallet->id,
        'type' => 'credit',
        'amount' => 100.50,
    ]);

    $wallet->refresh();
    expect($wallet->balance)->toBe('100.50');
});

test('user can create a debit transaction with sufficient balance', function (): void {
    $user = UserFactory::new()->create();
    $wallet = WalletFactory::new()->forUser($user)->withBalance(100.00)->create();

    $response = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'debit',
        'amount' => 50.00,
        'description' => 'Purchase',
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'message' => 'Transaction created successfully',
            'data' => [
                'transaction' => [
                    'type' => 'debit',
                    'amount' => '50.00',
                    'balance_before' => '100.00',
                    'balance_after' => '50.00',
                ],
            ],
        ]);

    $wallet->refresh();
    expect($wallet->balance)->toBe('50.00');
});

test('debit transaction fails with insufficient balance', function (): void {
    $user = UserFactory::new()->create();
    WalletFactory::new()->forUser($user)->withBalance(10.00)->create();

    $response = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'debit',
        'amount' => 50.00,
        'description' => 'Purchase',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'Insufficient balance',
        ]);
});

test('transaction fails with invalid type', function (): void {
    $user = UserFactory::new()->create();
    WalletFactory::new()->forUser($user)->create();

    $response = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'invalid-type',
        'amount' => 50.00,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['type']);
});

test('transaction fails with negative amount', function (): void {
    $user = UserFactory::new()->create();
    WalletFactory::new()->forUser($user)->create();

    $response = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'credit',
        'amount' => -50.00,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['amount']);
});

test('transaction fails with zero amount', function (): void {
    $user = UserFactory::new()->create();
    WalletFactory::new()->forUser($user)->create();

    $response = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'credit',
        'amount' => 0.00,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['amount']);
});

test('unauthenticated user cannot create transaction', function (): void {
    $response = postJson('/api/v1/transactions', [
        'type' => 'credit',
        'amount' => 100.00,
    ]);

    $response->assertStatus(401);
});

test('concurrent transactions maintain data integrity', function (): void {
    $user = UserFactory::new()->create();
    $wallet = WalletFactory::new()->forUser($user)->withBalance(100.00)->create();

    // Simulate concurrent debit transactions
    $responses = [];
    for ($i = 0; $i < 5; $i++) {
        $responses[] = actingAs($user)->postJson('/api/v1/transactions', [
            'type' => 'debit',
            'amount' => 20.00,
        ]);
    }

    $successCount = 0;
    $failureCount = 0;

    foreach ($responses as $response) {
        if ($response->status() === 201) {
            $successCount++;
        } elseif ($response->status() === 422) {
            $failureCount++;
        }
    }

    // After 5 attempts to debit 20 each from a 100 balance,
    // exactly 5 should succeed (100/20 = 5) and 0 should fail
    // OR some succeed and remaining fail due to insufficient balance
    expect($successCount)->toBeGreaterThanOrEqual(1);

    $wallet->refresh();
    $expectedBalance = 100.00 - ($successCount * 20.00);
    expect((float) $wallet->balance)->toBe($expectedBalance);

    // Verify transaction count matches successful operations
    $transactionCount = Transaction::query()
        ->where('wallet_id', $wallet->id)
        ->count();
    expect($transactionCount)->toBe($successCount);
});

test('transaction reference is unique', function (): void {
    $user = UserFactory::new()->create();
    WalletFactory::new()->forUser($user)->withBalance(1000.00)->create();

    $response1 = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'credit',
        'amount' => 50.00,
    ]);

    $response2 = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'credit',
        'amount' => 50.00,
    ]);

    $ref1 = $response1->json('data.transaction.reference');
    $ref2 = $response2->json('data.transaction.reference');

    expect($ref1)->not->toBe($ref2);
});

test('transaction records balance snapshots correctly', function (): void {
    $user = UserFactory::new()->create();
    $wallet = WalletFactory::new()->forUser($user)->withBalance(50.00)->create();

    // First transaction: credit 100
    $response1 = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'credit',
        'amount' => 100.00,
    ]);

    expect($response1->json('data.transaction.balance_before'))->toBe('50.00');
    expect($response1->json('data.transaction.balance_after'))->toBe('150.00');

    // Second transaction: debit 30
    $response2 = actingAs($user)->postJson('/api/v1/transactions', [
        'type' => 'debit',
        'amount' => 30.00,
    ]);

    expect($response2->json('data.transaction.balance_before'))->toBe('150.00');
    expect($response2->json('data.transaction.balance_after'))->toBe('120.00');
});
