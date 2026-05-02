<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_api_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJson([
                'status' => 'ok',
            ]);
    }

    public function test_a_user_can_register_and_receives_a_verification_email(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'test-suite',
        ]);

        $response->assertCreated()
            ->assertJson([
                'message' => 'Registered successfully. Please verify your email address.',
                'user' => [
                    'email' => 'test@example.com',
                    'is_active' => false,
                ],
            ])
            ->assertJsonMissing(['token']);

        $user = User::where('email', 'test@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertFalse($user->is_active);
        $this->assertNull($user->email_verified_at);
    }

    public function test_a_registered_user_can_verify_their_email_and_activate_the_account(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'name' => 'Verify User',
            'email' => 'verify@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'test-suite',
        ]);

        $user = User::where('email', 'verify@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user): bool {
            $response = $this->get($notification->toMail($user)->actionUrl);

            $response->assertOk()
                ->assertJson([
                    'message' => 'Email verified successfully. Your account is now active.',
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                        'is_active' => true,
                    ],
                ]);

            return true;
        });

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_an_unverified_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'pending@example.com',
            'password' => Hash::make('password123'),
            'email_verified_at' => null,
            'is_active' => false,
            'is_trashed' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => 'pending@example.com',
            'password' => 'password123',
            'device_name' => 'test-suite',
        ])->assertForbidden()
            ->assertJson([
                'message' => 'Please verify your email address before logging in.',
            ]);
    }

    public function test_a_verified_active_user_can_login_and_receive_a_token(): void
    {
        User::factory()->create([
            'email' => 'active@example.com',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
            'is_active' => true,
            'is_trashed' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => 'active@example.com',
            'password' => 'password123',
            'device_name' => 'test-suite',
        ])->assertOk()
            ->assertJsonStructure([
                'message',
                'token',
                'user' => ['id', 'name', 'email'],
            ]);
    }

    public function test_a_verified_but_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
            'is_active' => false,
            'is_trashed' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => 'inactive@example.com',
            'password' => 'password123',
            'device_name' => 'test-suite',
        ])->assertForbidden()
            ->assertJson([
                'message' => 'Your account is inactive.',
            ]);
    }

    public function test_a_trashed_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'trashed@example.com',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
            'is_active' => true,
            'is_trashed' => true,
        ]);

        $this->postJson('/api/login', [
            'email' => 'trashed@example.com',
            'password' => 'password123',
            'device_name' => 'test-suite',
        ])->assertForbidden()
            ->assertJson([
                'message' => 'Your account has been deleted.',
            ]);
    }

    public function test_an_authenticated_verified_user_can_fetch_their_profile(): void
    {
        $user = User::factory()->create([
            'email' => 'profile@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'is_trashed' => false,
        ]);

        $token = $user->createToken('test-suite', ['access-api'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJson([
                'email' => 'profile@example.com',
            ]);
    }

    public function test_an_unverified_user_token_cannot_access_approved_routes(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
            'is_active' => false,
            'is_trashed' => false,
        ]);

        $token = $user->createToken('test-suite', ['access-api'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertForbidden()
            ->assertJson([
                'message' => 'Please verify your email address before accessing this resource.',
            ]);
    }

    public function test_an_unauthenticated_user_cannot_fetch_their_profile(): void
    {
        $this->getJson('/api/user')
            ->assertUnauthorized();
    }
}