<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    public function test_can_list_accounts(): void
    {
        Account::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/accounts');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'accounts' => [
                    '*' => ['id', 'name', 'type', 'color', 'is_active', 'sort_order']
                ]
            ]);
    }

    public function test_can_create_account(): void
    {
        $accountData = [
            'name' => 'Test Account',
            'type' => 'cash',
            'color' => '#FF0000',
            'has_fee' => false,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/accounts', $accountData);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Account created successfully',
                'account' => [
                    'name' => 'Test Account',
                    'type' => 'cash',
                ]
            ]);

        $this->assertDatabaseHas('accounts', [
            'name' => 'Test Account',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_cannot_create_duplicate_account_name(): void
    {
        Account::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Existing Account',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/accounts', [
            'name' => 'Existing Account',
            'type' => 'cash',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_can_update_account(): void
    {
        $account = Account::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Old Name',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/accounts/{$account->id}", [
            'name' => 'New Name',
            'type' => 'bank',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Account updated successfully',
                'account' => [
                    'name' => 'New Name',
                    'type' => 'bank',
                ]
            ]);

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'name' => 'New Name',
        ]);
    }

    public function test_cannot_update_other_users_account(): void
    {
        $otherUser = User::factory()->create();
        $account = Account::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/accounts/{$account->id}", [
            'name' => 'New Name',
        ]);

        $response->assertStatus(404);
    }

    public function test_can_delete_account(): void
    {
        $account = Account::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson("/api/accounts/{$account->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Account deleted successfully',
            ]);

        $this->assertDatabaseMissing('accounts', [
            'id' => $account->id,
        ]);
    }

    public function test_can_toggle_account_status(): void
    {
        $account = Account::factory()->create([
            'user_id' => $this->user->id,
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->patchJson("/api/accounts/{$account->id}/toggle");

        $response->assertStatus(200);

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'is_active' => false,
        ]);
    }

    public function test_can_reorder_accounts(): void
    {
        $account1 = Account::factory()->create(['user_id' => $this->user->id, 'sort_order' => 1]);
        $account2 = Account::factory()->create(['user_id' => $this->user->id, 'sort_order' => 2]);
        $account3 = Account::factory()->create(['user_id' => $this->user->id, 'sort_order' => 3]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->patchJson('/api/accounts/reorder', [
            'account_ids' => [$account3->id, $account1->id, $account2->id],
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('accounts', [
            'id' => $account3->id,
            'sort_order' => 1,
        ]);

        $this->assertDatabaseHas('accounts', [
            'id' => $account1->id,
            'sort_order' => 2,
        ]);

        $this->assertDatabaseHas('accounts', [
            'id' => $account2->id,
            'sort_order' => 3,
        ]);
    }

    public function test_unauthorized_access_returns_401(): void
    {
        $response = $this->getJson('/api/accounts');

        $response->assertStatus(401);
    }
}
