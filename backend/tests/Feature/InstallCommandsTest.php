<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\StarterMenuSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Commands and seeders used when installing the POS at a new shop. */
class InstallCommandsTest extends TestCase
{
    public function test_create_admin_makes_an_active_admin(): void
    {
        $this->artisan('pos:create-admin', ['--name' => 'Shop Owner', '--email' => 'owner@shop.test'])
            ->expectsQuestion('Password (at least 8 characters, hidden while typing)', 'OwnerPass2026')
            ->expectsQuestion('Type the password again', 'OwnerPass2026')
            ->assertSuccessful();

        $user = User::where('email', 'owner@shop.test')->first();
        $this->assertSame('admin', $user->role->name);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('OwnerPass2026', $user->password));
    }

    public function test_create_admin_rejects_a_short_password(): void
    {
        $this->artisan('pos:create-admin', ['--name' => 'Owner', '--email' => 'o@shop.test'])
            ->expectsQuestion('Password (at least 8 characters, hidden while typing)', 'short')
            ->expectsQuestion('Type the password again', 'short')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'o@shop.test']);
    }

    public function test_starter_menu_has_products_and_options_but_no_demo_accounts(): void
    {
        $this->seed(StarterMenuSeeder::class);

        $this->assertGreaterThan(5, Product::count());
        $this->assertTrue(Product::where('name', 'Cappuccino')->first()->modifierGroups()->exists());
        $this->assertDatabaseMissing('users', ['email' => 'admin@coffeepos.test']);
        $this->assertDatabaseCount('expenses', 0);
    }
}
