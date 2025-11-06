<?php

use Tests\Factories\UserFactory;
use Tests\Factories\WalletFactory;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

test('authenticated user can get their wallet balance', function (): void {
    $user = UserFactory::new()->create();
    $wallet = WalletFactory::new()->forUser($user)->withBalance(100.50)->create();

    $response = actingAs($user)->getJson('/api/v1/wallets/balance');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'balance' => '100.50',
                'wallet_id' => $wallet->id,
            ],
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'balance',
                'wallet_id',
                'last_updated',
            ],
        ]);
});

test('unauthenticated user cannot get wallet balance', function (): void {
    $response = getJson('/api/v1/wallets/balance');

    $response->assertStatus(401);
});

test('user without wallet gets 404', function (): void {
    $user = UserFactory::new()->create();

    $response = actingAs($user)->getJson('/api/v1/wallets/balance');

    $response->assertStatus(404);
});
