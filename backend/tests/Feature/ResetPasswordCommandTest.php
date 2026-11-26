<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResetPasswordCommandTest extends TestCase
{
    public function test_admin_can_reset_a_password_from_the_terminal(): void
    {
        $user = User::factory()->role('admin')->create(['email' => 'boss@test.com']);
        $user->createToken('old');

        $this->artisan('pos:reset-password', ['email' => 'boss@test.com'])
            ->expectsQuestion('New password (at least 8 characters, hidden while typing)', 'MyCoffee2026')
            ->expectsQuestion('Type it again', 'MyCoffee2026')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('MyCoffee2026', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/v1/auth/login', ['email' => 'boss@test.com', 'password' => 'MyCoffee2026'])->assertOk();
    }

    public function test_mismatched_passwords_change_nothing(): void
    {
        $user = User::factory()->create(['email' => 'a@test.com', 'password' => 'original1']);

        $this->artisan('pos:reset-password', ['email' => 'a@test.com'])
            ->expectsQuestion('New password (at least 8 characters, hidden while typing)', 'newpass123')
            ->expectsQuestion('Type it again', 'different1')
            ->assertFailed();

        $this->assertTrue(Hash::check('original1', $user->fresh()->password));
    }
}
