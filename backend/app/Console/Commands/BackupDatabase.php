<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Full backup of the POS database into SQL Server's own Backup folder.
 * One file per weekday (coffee_pos_Mon.bak ... coffee_pos_Sun.bak), so the
 * last 7 days are always kept and old files are overwritten automatically.
 *   php artisan pos:backup
 */
class BackupDatabase extends Command
{
    protected $signature = 'pos:backup';

    protected $description = 'Back up the POS database (keeps one backup per weekday)';

    public function handle(): int
    {
        $name = config('database.connections.sqlsrv.database');
        if (! preg_match('/^[A-Za-z0-9_]+$/', (string) $name)) {
            $this->error('Invalid database name.');

            return self::FAILURE;
        }

        $file = $name.'_'.now()->format('D').'.bak';   // relative name = SQL Server's default Backup folder

        try {
            // BACKUP cannot run inside a transaction; unprepared() sends it as-is.
            DB::unprepared("BACKUP DATABASE [{$name}] TO DISK = N'{$file}' WITH INIT, NAME = N'{$name} daily backup'");
            $folder = DB::selectOne("SELECT CAST(SERVERPROPERTY('InstanceDefaultBackupPath') AS nvarchar(400)) AS path")?->path;
        } catch (\Throwable $e) {
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup saved: '.($folder ? rtrim($folder, '\\').'\\' : '').$file);

        return self::SUCCESS;
    }
}
