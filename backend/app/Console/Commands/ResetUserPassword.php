<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Set a new password for a user from the terminal (when nobody can log in).
 *   php artisan pos:reset-password admin@coffeepos.test
 * The password is typed hidden and never shown or logged.
 */
class ResetUserPassword extends Command
{
    protected $signature = 'pos:reset-password {email : The account email}';

    protected $description = 'Set a new password for a POS user account';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No user with that email.');

            return self::FAILURE;
        }

        $password = $this->secret('New password (at least 8 characters, hidden while typing)');
        $confirm = $this->secret('Type it again');

        if ($password !== $confirm) {
            $this->error('The two passwords are different. Nothing changed.');

            return self::FAILURE;
        }
        if (Validator::make(['p' => $password], ['p' => 'required|string|min:8'])->fails()) {
            $this->error('The password must be at least 8 characters. Nothing changed.');

            return self::FAILURE;
        }

        $user->update(['password' => $password, 'is_active' => true]);   // hashed by the model
        $user->tokens()->delete();
        $this->info("Password changed for {$user->email}. You can log in now.");

        return self::SUCCESS;
    }
}
