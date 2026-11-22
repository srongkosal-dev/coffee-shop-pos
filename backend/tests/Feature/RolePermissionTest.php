<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    public function test_cashier_cannot_manage_employees_or_users(): void
    {
        $this->actingAsRole(Role::CASHIER);

        $this->getJson('/api/v1/employees')->assertForbidden();
        $this->getJson('/api/v1/users')->assertForbidden();
        $this->getJson('/api/v1/reports/daily')->assertForbidden();
    }

    public function test_manager_can_manage_employees_but_not_users(): void
    {
        $this->actingAsRole(Role::MANAGER);

        $this->getJson('/api/v1/employees')->assertOk();
        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_admin_can_manage_users(): void
    {
        $this->actingAsRole(Role::ADMIN);

        $this->getJson('/api/v1/users')->assertOk();
        $this->getJson('/api/v1/roles')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_inactive_user_with_old_token_is_blocked(): void
    {
        $user = User::factory()->role(Role::ADMIN)->inactive()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')->assertForbidden();
    }
}
