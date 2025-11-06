<?php

use App\Models\User;
use Tests\Factories\UserFactory;
use Tests\Factories\WalletFactory;
use function Pest\Laravel\postJson;

test('user can register with valid data', function (): void {
    $response = postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => ['id', 'name', 'email'],
                'access_token',
                'token_type',
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'john@example.com',
    ]);

    $this->assertDatabaseHas('wallets', [
        'user_id' => $response->json('data.user.id'),
        'balance' => 0.00,
    ]);
});

test('registration fails with invalid email', function (): void {
    $response = postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'invalid-email',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('registration fails with mismatched passwords', function (): void {
    $response = postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'DifferentPassword!',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('user can login with valid credentials', function (): void {
    $user = UserFactory::new()->create([
        'email' => 'john@example.com',
        'password' => bcrypt('Password123!'),
    ]);

    $response = postJson('/api/v1/login', [
        'email' => 'john@example.com',
        'password' => 'Password123!',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => ['id', 'name', 'email'],
                'access_token',
                'token_type',
            ],
        ]);
});

test('login fails with invalid credentials', function (): void {
    $user = UserFactory::new()->create([
        'email' => 'john@example.com',
        'password' => bcrypt('Password123!'),
    ]);

    $response = postJson('/api/v1/login', [
        'email' => 'john@example.com',
        'password' => 'WrongPassword',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('user can logout successfully', function (): void {
    $user = UserFactory::new()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $response = postJson('/api/v1/logout', [], [
        'Authorization' => 'Bearer ' . $token,
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);

    $this->assertDatabaseMissing('personal_access_tokens', [
        'tokenable_id' => $user->id,
        'tokenable_type' => User::class,
    ]);
});
