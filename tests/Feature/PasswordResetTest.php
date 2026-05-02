<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AdminPasswordOtpNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => true,
            'is_admin' => true,
            'is_trashed' => false,
        ]);

        return $admin->createToken('test-suite', ['access-api'])->plainTextToken;
    }

    public function test_a_user_can_request_a_password_reset_link(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset@example.com',
        ]);

        $this->postJson('/api/forgot-password', [
            'email' => $user->email,
        ])->assertOk()
            ->assertJson([
                'message' => 'If an account with that email exists, a password reset link has been sent.',
            ]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function (ResetPassword $notification, array $channels) use ($user): bool {
                return in_array('mail', $channels, true)
                    && str_contains($notification->toMail($user)->actionUrl, '/reset-password?token=')
                    && str_contains($notification->toMail($user)->actionUrl, 'email='.urlencode($user->email));
            }
        );
    }

    public function test_forgot_password_does_not_expose_whether_the_email_exists(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', [
            'email' => 'missing@example.com',
        ])->assertOk()
            ->assertJson([
                'message' => 'If an account with that email exists, a password reset link has been sent.',
            ]);

        Notification::assertNothingSent();
    }

    public function test_a_user_can_reset_their_password_and_existing_tokens_are_revoked(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => Hash::make('old-password'),
        ]);

        $user->createToken('existing-device', ['access-api']);

        $token = Password::broker()->createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertOk()
            ->assertJson([
                'message' => __('passwords.reset'),
            ]);

        $this->assertTrue(Hash::check('new-password123', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_reset_password_rejects_an_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
        ]);

        $this->postJson('/api/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertStatus(422)
            ->assertJson([
                'message' => __('passwords.token'),
            ]);
    }

    public function test_an_admin_can_send_a_password_reset_otp_to_a_verified_user_and_it_is_audit_logged(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'otp@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'is_trashed' => false,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->adminToken())
            ->postJson('/api/userSendOtp/'.$user->id)
            ->assertOk()
            ->assertJson([
                'message' => 'Password reset OTP sent successfully.',
            ]);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'otp@example.com',
        ]);

        $this->assertDatabaseHas('user_otp_audit_logs', [
            'target_user_id' => $user->id,
            'target_email' => 'otp@example.com',
            'status' => 'sent',
        ]);

        Notification::assertSentTo(
            $user,
            AdminPasswordOtpNotification::class,
        );
    }

    public function test_a_user_can_reset_their_password_with_an_admin_sent_otp(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'otp-reset@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'password' => Hash::make('old-password'),
            'is_trashed' => false,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->adminToken())
            ->postJson('/api/userSendOtp/'.$user->id)
            ->assertOk();

        $notification = null;

        Notification::assertSentTo(
            $user,
            AdminPasswordOtpNotification::class,
            function (AdminPasswordOtpNotification $sent) use (&$notification): bool {
                $notification = $sent;

                return true;
            }
        );

        $otp = $notification->otp();

        $this->postJson('/api/reset-password', [
            'token' => $otp,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertOk()
            ->assertJson([
                'message' => __('passwords.reset'),
            ]);

        $this->assertTrue(Hash::check('new-password123', $user->fresh()->password));
    }

    public function test_an_admin_cannot_send_a_password_reset_otp_to_an_unverified_user(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'pending-otp@example.com',
            'email_verified_at' => null,
            'is_active' => false,
            'is_trashed' => false,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->adminToken())
            ->postJson('/api/userSendOtp/'.$user->id)
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Cannot send a password reset OTP until the user verifies their email address.',
            ]);

        $this->assertDatabaseHas('user_otp_audit_logs', [
            'target_user_id' => $user->id,
            'status' => 'blocked_unverified',
        ]);

        Notification::assertNothingSent();
    }

    public function test_password_reset_otp_throttle_response_includes_remaining_wait_time(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'otp-throttle@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'is_trashed' => false,
        ]);

        $token = $this->adminToken();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/userSendOtp/'.$user->id)
            ->assertOk();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/userSendOtp/'.$user->id);

        $response->assertStatus(429)
            ->assertJsonStructure([
                'message',
                'wait_seconds',
            ]);

        $this->assertGreaterThan(0, $response->json('wait_seconds'));
        $this->assertStringContainsString('Please wait', $response->json('message'));

        $this->assertDatabaseHas('user_otp_audit_logs', [
            'target_user_id' => $user->id,
            'status' => 'throttled',
        ]);
    }

    public function test_an_admin_can_view_otp_audit_history_filtered_by_user_status_and_date_range(): void
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => true,
            'is_admin' => true,
            'is_trashed' => false,
        ]);

        $otherAdmin = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => true,
            'is_admin' => true,
            'is_trashed' => false,
        ]);

        $target = User::factory()->create([
            'email' => 'audit-target@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'is_trashed' => false,
        ]);

        $otherTarget = User::factory()->create([
            'email' => 'other-target@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
            'is_trashed' => false,
        ]);

        DB::table('user_otp_audit_logs')->insert([
            [
                'admin_user_id' => $admin->id,
                'target_user_id' => $target->id,
                'target_email' => $target->email,
                'status' => 'sent',
                'wait_seconds' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'meta' => json_encode(['verified' => true], JSON_THROW_ON_ERROR),
                'created_at' => Carbon::parse('2026-04-08 10:00:00'),
                'updated_at' => Carbon::parse('2026-04-08 10:00:00'),
            ],
            [
                'admin_user_id' => $admin->id,
                'target_user_id' => $target->id,
                'target_email' => $target->email,
                'status' => 'throttled',
                'wait_seconds' => 55,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'meta' => json_encode(['verified' => true], JSON_THROW_ON_ERROR),
                'created_at' => Carbon::parse('2026-04-07 10:00:00'),
                'updated_at' => Carbon::parse('2026-04-07 10:00:00'),
            ],
            [
                'admin_user_id' => $otherAdmin->id,
                'target_user_id' => $otherTarget->id,
                'target_email' => $otherTarget->email,
                'status' => 'sent',
                'wait_seconds' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'meta' => json_encode(['verified' => true], JSON_THROW_ON_ERROR),
                'created_at' => Carbon::parse('2026-04-08 12:00:00'),
                'updated_at' => Carbon::parse('2026-04-08 12:00:00'),
            ],
        ]);

        $token = $admin->createToken('test-suite', ['access-api'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/userOtpAuditList?user_id='.$target->id.'&status=sent&date_from=2026-04-08&date_to=2026-04-08')
            ->assertOk()
            ->assertJsonStructure([
                'logs' => [
                    '*' => [
                        'id',
                        'admin' => ['id', 'name', 'email'],
                        'target_user' => ['id', 'name', 'email'],
                        'status',
                        'wait_seconds',
                        'ip_address',
                        'user_agent',
                        'meta',
                        'created_at',
                    ],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonCount(1, 'logs')
            ->assertJson([
                'logs' => [
                    [
                        'status' => 'sent',
                        'target_user' => [
                            'id' => $target->id,
                            'email' => $target->email,
                        ],
                    ],
                ],
                'meta' => [
                    'total' => 1,
                ],
            ]);
    }

    public function test_non_admin_users_cannot_send_a_password_reset_otp(): void
    {
        $user = User::factory()->create([
            'is_trashed' => false,
        ]);

        $nonAdmin = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => true,
            'is_admin' => false,
            'is_trashed' => false,
        ]);

        $token = $nonAdmin->createToken('test-suite', ['access-api'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/userSendOtp/'.$user->id)
            ->assertForbidden();
    }

    public function test_non_admin_users_cannot_view_otp_audit_history(): void
    {
        $nonAdmin = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => true,
            'is_admin' => false,
            'is_trashed' => false,
        ]);

        $token = $nonAdmin->createToken('test-suite', ['access-api'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/userOtpAuditList')
            ->assertForbidden();
    }
}