<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_user_can_log_in_and_receives_a_token(): void
    {
        $user = User::factory()->role(Role::CASHIER)->create(['email' => 'cash@test.com', 'password' => 'secret123']);

        $response = $this->postJson('/api/v1/auth/login', ['email' => 'cash@test.com', 'password' => 'secret123']);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role' => ['name']]])
            ->assertJsonPath('user.role.name', 'cashier')
            ->assertJsonMissingPath('user.password');

        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_password_is_stored_hashed(): void
    {
        $user = User::factory()->create(['password' => 'plain-text-pass']);

        $this->assertNotSame('plain-text-pass', $user->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $user->getRawOriginal('password'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'a@test.com', 'password' => 'right-pass']);

        $this->postJson('/api/v1/auth/login', ['email' => 'a@test.com', 'password' => 'wrong-pass'])
            ->assertStatus(422)
            ->assertJsonMissingPath('token');
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->inactive()->create(['email' => 'off@test.com', 'password' => 'secret123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'off@test.com', 'password' => 'secret123'])
            ->assertForbidden();
    }

    public function test_token_works_for_me_and_logout_revokes_it(): void
    {
        User::factory()->create(['email' => 'me@test.com', 'password' => 'secret123']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'me@test.com', 'password' => 'secret123'])->json('token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', 'me@test.com');
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_protected_routes_need_login(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/sales')->assertUnauthorized();
    }
}
