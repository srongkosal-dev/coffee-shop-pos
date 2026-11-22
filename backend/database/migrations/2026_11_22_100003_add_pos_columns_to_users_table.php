<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * USER_ACCOUNT: Laravel's users table, extended with a role, an optional
 * employee link and an active/inactive flag.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles');
            $table->foreignId('employee_id')->nullable()->constrained('employees');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
        });

        // One employee can have at most one account. SQL Server treats NULLs as
        // equal in a normal unique index, so we use a filtered index instead.
        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('CREATE UNIQUE INDEX ux_users_employee_id ON users(employee_id) WHERE employee_id IS NOT NULL');
        } else {
            Schema::table('users', fn (Blueprint $table) => $table->unique('employee_id', 'ux_users_employee_id'));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('DROP INDEX ux_users_employee_id ON users');
        } else {
            Schema::table('users', fn (Blueprint $table) => $table->dropUnique('ux_users_employee_id'));
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropConstrainedForeignId('employee_id');
            $table->dropColumn(['is_active', 'last_login_at']);
        });
    }
};
