<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private function bearerToken(bool $isAdmin = false): string
    {
        $user = User::factory()->create([
            'email' => ($isAdmin ? 'admin-' : 'user-').Str::uuid().'@example.com',
            'is_admin' => $isAdmin,
            'is_active' => true,
        ]);

        return $user->createToken('test-suite', ['access-api'])->plainTextToken;
    }

    public function test_an_authenticated_user_can_list_users_with_pagination_meta(): void
    {
        User::factory()->count(20)->create();

        $this->withHeader('Authorization', 'Bearer '.$this->bearerToken())
            ->getJson('/api/userList?per_page=5&page=2')
            ->assertOk()
            ->assertJsonStructure([
                'users' => [
                    '*' => ['id', 'name', 'email', 'is_active', 'is_admin', 'is_trashed'],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJson([
                'meta' => [
                    'current_page' => 2,
                    'per_page' => 5,
                    'total' => 21,
                ],
            ]);
    }

    public function test_user_list_excludes_trashed_users(): void
    {
        $token = $this->bearerToken();

        $active = User::factory()->create([
            'email' => 'active@example.com',
            'is_trashed' => false,
        ]);

        $trashed = User::factory()->create([
            'email' => 'trashed@example.com',
            'is_trashed' => true,
        ]);

        $this->getJson('/api/userList', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonMissing([
                'email' => $trashed->email,
            ])
            ->assertJsonFragment([
                'email' => $active->email,
            ]);
    }

    public function test_an_admin_user_can_list_trashed_users(): void
    {
        $token = $this->bearerToken(true);

        $active = User::factory()->create([
            'email' => 'active@example.com',
            'is_trashed' => false,
        ]);

        $trashed = User::factory()->create([
            'email' => 'trashed@example.com',
            'is_trashed' => true,
        ]);

        $this->getJson('/api/userDeletedList', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonFragment([
                'email' => $trashed->email,
            ])
            ->assertJsonMissing([
                'email' => $active->email,
            ]);
    }

    public function test_an_authenticated_user_can_filter_and_search_users(): void
    {
        User::factory()->create([
            'name' => 'Alpha Admin',
            'email' => 'alpha@example.com',
            'is_admin' => true,
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Beta User',
            'email' => 'beta@example.com',
            'is_admin' => false,
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Gamma User',
            'email' => 'gamma@example.com',
            'is_admin' => true,
            'is_active' => false,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->bearerToken())
            ->getJson('/api/userList?search=Alpha&is_admin=1&is_active=1')
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJson([
                'users' => [
                    [
                        'email' => 'alpha@example.com',
                        'is_admin' => true,
                        'is_active' => true,
                    ],
                ],
            ]);
    }

    public function test_an_authenticated_user_can_get_a_user_by_id(): void
    {
        $target = User::factory()->create([
            'email' => 'target@example.com',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->bearerToken())
            ->getJson('/api/userGetById/'.$target->id)
            ->assertOk()
            ->assertJson([
                'user' => [
                    'id' => $target->id,
                    'email' => 'target@example.com',
                ],
            ]);
    }

    public function test_an_admin_user_can_create_a_user_with_flags(): void
    {
        $this->withHeader('Authorization', 'Bearer '.$this->bearerToken(true))
            ->postJson('/api/userCreate', [
                'name' => 'Created User',
                'email' => 'created@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'is_active' => true,
                'is_admin' => true,
                'is_trashed' => false,
            ])
            ->assertCreated()
            ->assertJson([
                'message' => 'User created successfully.',
                'user' => [
                    'email' => 'created@example.com',
                    'is_active' => true,
                    'is_admin' => true,
                    'is_trashed' => false,
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'created@example.com',
            'is_active' => 1,
            'is_admin' => 1,
            'is_trashed' => 0,
        ]);
    }

    public function test_an_admin_user_can_update_a_user_and_flags(): void
    {
        $target = User::factory()->create([
            'email' => 'before@example.com',
            'is_active' => false,
            'is_admin' => false,
            'is_trashed' => false,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->bearerToken(true))
            ->putJson('/api/userUpdate/'.$target->id, [
                'name' => 'Updated Name',
                'email' => 'after@example.com',
                'password' => 'new-password123',
                'password_confirmation' => 'new-password123',
                'is_active' => true,
                'is_admin' => true,
                'is_trashed' => true,
            ])
            ->assertOk()
            ->assertJson([
                'message' => 'User updated successfully.',
                'user' => [
                    'email' => 'after@example.com',
                    'name' => 'Updated Name',
                    'is_active' => true,
                    'is_admin' => true,
                    'is_trashed' => true,
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'email' => 'after@example.com',
            'name' => 'Updated Name',
            'is_active' => 1,
            'is_admin' => 1,
            'is_trashed' => 1,
        ]);

        $this->assertTrue(Hash::check('new-password123', $target->fresh()->password));
    }

    public function test_an_admin_user_can_move_a_user_to_trash(): void
    {
        $target = User::factory()->create([
            'email' => 'trash@example.com',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->bearerToken(true))
            ->deleteJson('/api/userDelete/'.$target->id)
            ->assertOk()
            ->assertJson([
                'message' => 'User moved to trash successfully.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'is_trashed' => 1,
        ]);
    }

    public function test_an_admin_user_can_restore_a_trashed_user(): void
    {
        $target = User::factory()->create([
            'email' => 'restore@example.com',
            'is_trashed' => true,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->bearerToken(true))
            ->putJson('/api/userRestore/'.$target->id)
            ->assertOk()
            ->assertJson([
                'message' => 'User restored successfully.',
                'user' => [
                    'email' => 'restore@example.com',
                    'is_trashed' => false,
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'is_trashed' => 0,
        ]);
    }

    public function test_an_admin_user_can_delete_a_trashed_user_permanently(): void
    {
        $target = User::factory()->create([
            'email' => 'delete@example.com',
            'is_trashed' => true,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->bearerToken(true))
            ->deleteJson('/api/userDeletePermanently/'.$target->id)
            ->assertOk()
            ->assertJson([
                'message' => 'User deleted permanently successfully.',
            ]);

        $this->assertDatabaseMissing('users', [
            'id' => $target->id,
        ]);
    }

    public function test_non_admin_users_cannot_access_admin_only_user_management_routes(): void
    {
        $target = User::factory()->create([
            'is_trashed' => true,
        ]);
        $token = $this->bearerToken(false);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/userDeletedList')
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/userCreate', [
                'name' => 'Blocked',
                'email' => 'blocked@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/userUpdate/'.$target->id, [
                'name' => 'Blocked',
            ])
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/userRestore/'.$target->id)
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/userDelete/'.$target->id)
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/userDeletePermanently/'.$target->id)
            ->assertForbidden();
    }

    public function test_user_crud_routes_require_authentication(): void
    {
        $this->getJson('/api/userList')->assertUnauthorized();
        $this->getJson('/api/userGetById/1')->assertUnauthorized();
        $this->getJson('/api/userDeletedList')->assertUnauthorized();
        $this->postJson('/api/userCreate', [])->assertUnauthorized();
        $this->putJson('/api/userUpdate/1', [])->assertUnauthorized();
        $this->putJson('/api/userRestore/1', [])->assertUnauthorized();
        $this->deleteJson('/api/userDelete/1')->assertUnauthorized();
        $this->deleteJson('/api/userDeletePermanently/1')->assertUnauthorized();
    }
}