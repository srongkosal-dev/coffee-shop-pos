<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

/**
 * Base class for all tests. Tests run against the SQL Server database
 * "coffee_pos_test" (see phpunit.xml). RefreshDatabase migrates it once and
 * wraps every test in a transaction that is rolled back afterwards.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Roles, payment methods, expense categories and settings for every test. */
    protected bool $seed = true;

    protected string $seeder = ReferenceDataSeeder::class;

    /** Create a user with the given role and authenticate as them. */
    protected function actingAsRole(string $role): User
    {
        $user = User::factory()->role($role)->create();
        Sanctum::actingAs($user);

        return $user;
    }
}
