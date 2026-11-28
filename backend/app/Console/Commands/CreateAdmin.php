<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Create the first admin account on a new installation.
 *   php artisan pos:create-admin
 * The password is typed hidden and never shown or logged.
 */
class CreateAdmin extends Command
{
    protected $signature = 'pos:create-admin {--name=} {--email=}';

    protected $description = 'Create (or reset) an administrator account for the POS';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Admin name (e.g. the shop owner)');
        $email = $this->option('email') ?: $this->ask('Admin email (used to log in)');
        $password = $this->secret('Password (at least 8 characters, hidden while typing)');
        $confirm = $this->secret('Type the password again');

        $check = Validator::make(compact('name', 'email', 'password'), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8',
        ]);
        if ($check->fails()) {
            foreach ($check->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        if ($password !== $confirm) {
            $this->error('The two passwords are different. Nothing changed.');

            return self::FAILURE;
        }

        $roleId = Role::where('name', Role::ADMIN)->value('id');
        if (! $roleId) {
            $this->error('Roles are missing. Run: php artisan db:seed --class=ReferenceDataSeeder');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name, 'password' => $password, 'role_id' => $roleId, 'is_active' => true,
        ]);
        $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated')." admin account {$email}.");

        return self::SUCCESS;
    }
}
