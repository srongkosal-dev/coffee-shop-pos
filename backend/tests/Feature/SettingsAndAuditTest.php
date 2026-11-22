<?php

namespace Tests\Feature;

use App\Models\Role;
use Tests\TestCase;

class SettingsAndAuditTest extends TestCase
{
    public function test_everyone_can_read_settings_but_only_admin_can_change_them(): void
    {
        $this->actingAsRole(Role::CASHIER);
        $this->getJson('/api/v1/settings')->assertOk()->assertJsonPath('data.currency_symbol', '$');
        $this->putJson('/api/v1/settings', ['shop_name' => 'X', 'currency_symbol' => '$'])->assertForbidden();

        $this->actingAsRole(Role::ADMIN);
        $this->putJson('/api/v1/settings', ['shop_name' => 'Kosal Coffee', 'currency_symbol' => '$', 'receipt_footer' => 'Thanks!'])
            ->assertOk()->assertJsonPath('data.shop_name', 'Kosal Coffee');

        $this->getJson('/api/v1/audit-logs?type=Setting')->assertOk()->assertJsonPath('data.0.action', 'updated');
    }

    public function test_audit_log_never_stores_passwords(): void
    {
        $this->actingAsRole(Role::ADMIN);
        $this->postJson('/api/v1/users', [
            'name' => 'New', 'email' => 'new@test.com', 'password' => 'supersecret1',
            'role_id' => Role::where('name', 'cashier')->value('id'),
        ])->assertCreated();

        $this->assertDatabaseMissing('audit_logs', ['new_values' => '%supersecret1%']);
        $logs = $this->getJson('/api/v1/audit-logs?type=User')->json('data');
        $this->assertStringNotContainsString('supersecret1', json_encode($logs));
    }
}
