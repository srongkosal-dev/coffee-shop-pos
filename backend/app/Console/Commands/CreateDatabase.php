<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Create the SQL Server database named in .env (DB_DATABASE) if it does not exist.
 *   php artisan pos:create-database
 */
class CreateDatabase extends Command
{
    protected $signature = 'pos:create-database';

    protected $description = 'Create the SQL Server database from .env if it is missing';

    public function handle(): int
    {
        $name = config('database.connections.sqlsrv.database');
        if (! preg_match('/^[A-Za-z0-9_]+$/', (string) $name)) {
            $this->error('DB_DATABASE may only contain letters, numbers and _.');

            return self::FAILURE;
        }

        // Connect to the "master" database to create the new one.
        Config::set('database.connections.sqlsrv_master', array_merge(
            config('database.connections.sqlsrv'), ['database' => 'master']
        ));

        try {
            DB::connection('sqlsrv_master')->statement("IF DB_ID('{$name}') IS NULL CREATE DATABASE [{$name}]");
        } catch (\Throwable $e) {
            $this->error('Could not connect to SQL Server: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Database {$name} is ready.");

        return self::SUCCESS;
    }
}
