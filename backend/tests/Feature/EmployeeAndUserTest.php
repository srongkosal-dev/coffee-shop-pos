<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

class EmployeeAndUserTest extends TestCase
{
    private function employeePayload(array $overrides = []): array
    {
        return array_merge([
            'employee_code' => 'EMP-100', 'first_name' => 'Srey', 'last_name' => 'Neang',
            'phone' => '099 000 111', 'position' => 'Barista', 'salary' => 280,
            'hire_date' => '2026-01-15', 'status' => 'active',
        ], $overrides);
    }

    public function test_manager_can_create_update_and_search_employees(): void
    {
        $this->actingAsRole(Role::MANAGER);

        $id = $this->postJson('/api/v1/employees', $this->employeePayload())
            ->assertCreated()->assertJsonPath('data.full_name', 'Srey Neang')->json('data.id');

        $this->putJson("/api/v1/employees/$id", $this->employeePayload(['salary' => 300, 'status' => 'on_leave']))
            ->assertOk()->assertJsonPath('data.salary', 300)->assertJsonPath('data.status', 'on_leave');

        $this->getJson('/api/v1/employees?search=Neang')->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'Employee', 'action' => 'updated']);
    }

    public function test_employee_validation(): void
    {
        $this->actingAsRole(Role::MANAGER);

        $this->postJson('/api/v1/employees', $this->employeePayload(['salary' => -5, 'first_name' => '']))
            ->assertStatus(422)->assertJsonValidationErrors(['salary', 'first_name']);
    }

    public function test_admin_creates_user_linked_to_employee(): void
    {
        $this->actingAsRole(Role::ADMIN);
        $employee = Employee::create($this->employeePayload());
        $cashierRole = Role::where('name', Role::CASHIER)->value('id');

        $this->postJson('/api/v1/users', [
            'name' => 'Srey Neang', 'email' => 'srey@test.com', 'password' => 'password123',
            'role_id' => $cashierRole, 'employee_id' => $employee->id,
        ])->assertCreated()->assertJsonPath('data.employee.full_name', 'Srey Neang');

        // The same employee cannot get a second account.
        $this->postJson('/api/v1/users', [
            'name' => 'Copy', 'email' => 'copy@test.com', 'password' => 'password123',
            'role_id' => $cashierRole, 'employee_id' => $employee->id,
        ])->assertStatus(422)->assertJsonValidationErrors('employee_id');
    }

    public function test_deactivating_a_user_revokes_their_tokens(): void
    {
        $this->actingAsRole(Role::ADMIN);
        $cashier = User::factory()->create();
        $cashier->createToken('pos');

        $this->deleteJson("/api/v1/users/{$cashier->id}")->assertOk();

        $this->assertFalse($cashier->fresh()->is_active);
        $this->assertSame(0, $cashier->tokens()->count());
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = $this->actingAsRole(Role::ADMIN);

        $this->deleteJson("/api/v1/users/{$admin->id}")->assertStatus(422);
    }
}
