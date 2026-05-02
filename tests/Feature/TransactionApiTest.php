<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Month;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Month $month;
    private Account $account;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test')->plainTextToken;

        $this->month = Month::factory()->create([
            'user_id' => $this->user->id,
            'year' => 2024,
            'month' => 1,
            'is_closed' => false,
        ]);

        $this->account = Account::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Cash',
            'type' => 'cash',
        ]);
    }

    public function test_can_list_transactions(): void
    {
        Transaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'month_id' => $this->month->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/transactions?month_id={$this->month->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'transactions' => [
                    '*' => ['id', 'date', 'purpose', 'type', 'lines']
                ]
            ]);
    }

    public function test_can_create_expense_transaction(): void
    {
        $transactionData = [
            'month_id' => $this->month->id,
            'date' => '2024-01-15',
            'purpose' => 'Grocery Shopping',
            'type' => 'expense',
            'lines' => [
                [
                    'account_id' => $this->account->id,
                    'amount_out' => 50.00,
                    'fee' => 0,
                ]
            ]
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/transactions', $transactionData);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Transaction created successfully',
                'transaction' => [
                    'purpose' => 'Grocery Shopping',
                    'type' => 'expense',
                ]
            ]);

        $this->assertDatabaseHas('transactions', [
            'purpose' => 'Grocery Shopping',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_create_income_transaction(): void
    {
        $transactionData = [
            'month_id' => $this->month->id,
            'date' => '2024-01-15',
            'purpose' => 'Salary',
            'type' => 'income',
            'lines' => [
                [
                    'account_id' => $this->account->id,
                    'amount_in' => 5000.00,
                ]
            ]
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/transactions', $transactionData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('transactions', [
            'purpose' => 'Salary',
            'type' => 'income',
        ]);
    }

    public function test_can_create_transfer_transaction(): void
    {
        $destinationAccount = Account::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Bank',
            'type' => 'bank',
        ]);

        $transactionData = [
            'month_id' => $this->month->id,
            'date' => '2024-01-15',
            'purpose' => 'Cash to Bank',
            'type' => 'transfer',
            'lines' => [
                [
                    'account_id' => $this->account->id,
                    'amount_out' => 100.00,
                    'fee' => 2.00,
                ],
                [
                    'account_id' => $destinationAccount->id,
                    'amount_in' => 100.00,
                ]
            ]
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/transactions', $transactionData);

        $response->assertStatus(201)
            ->assertJson([
                'transaction' => [
                    'type' => 'transfer',
                ]
            ]);
    }

    public function test_cannot_create_transaction_in_closed_month(): void
    {
        $this->month->update(['is_closed' => true]);

        $transactionData = [
            'month_id' => $this->month->id,
            'date' => '2024-01-15',
            'purpose' => 'Test',
            'type' => 'expense',
            'lines' => [
                [
                    'account_id' => $this->account->id,
                    'amount_out' => 50.00,
                ]
            ]
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/transactions', $transactionData);

        $response->assertStatus(403);
    }

    public function test_can_update_transaction(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'month_id' => $this->month->id,
            'purpose' => 'Old Purpose',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/transactions/{$transaction->id}", [
            'purpose' => 'New Purpose',
            'lines' => [
                [
                    'account_id' => $this->account->id,
                    'amount_out' => 75.00,
                ]
            ]
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Transaction updated successfully',
                'transaction' => [
                    'purpose' => 'New Purpose',
                ]
            ]);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'purpose' => 'New Purpose',
        ]);
    }

    public function test_can_delete_transaction(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'month_id' => $this->month->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson("/api/transactions/{$transaction->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Transaction deleted successfully',
            ]);

        $this->assertDatabaseMissing('transactions', [
            'id' => $transaction->id,
        ]);
    }

    public function test_cannot_delete_transaction_from_closed_month(): void
    {
        $this->month->update(['is_closed' => true]);

        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'month_id' => $this->month->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson("/api/transactions/{$transaction->id}");

        $response->assertStatus(403);
    }

    public function test_validates_required_fields(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/transactions', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['month_id', 'date', 'purpose', 'type', 'lines']);
    }

    public function test_validates_transaction_type(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/transactions', [
            'month_id' => $this->month->id,
            'date' => '2024-01-15',
            'purpose' => 'Test',
            'type' => 'invalid_type',
            'lines' => [
                ['account_id' => $this->account->id, 'amount_out' => 50]
            ]
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_cannot_access_other_users_transactions(): void
    {
        $otherUser = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/transactions/{$transaction->id}");

        $response->assertStatus(404);
    }

    public function test_can_add_categories_to_transaction(): void
    {
        $category = \App\Models\Category::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Food',
        ]);

        $transactionData = [
            'month_id' => $this->month->id,
            'date' => '2024-01-15',
            'purpose' => 'Restaurant',
            'type' => 'expense',
            'category_ids' => [$category->id],
            'lines' => [
                [
                    'account_id' => $this->account->id,
                    'amount_out' => 30.00,
                ]
            ]
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/transactions', $transactionData);

        $response->assertStatus(201);

        $transaction = Transaction::latest()->first();
        $this->assertTrue($transaction->categories->contains($category));
    }
}
