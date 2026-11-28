@echo off
rem Back up the POS database (one file per weekday, so the last 7 days are kept).
rem The setup script can run this every evening with Windows Task Scheduler.
cd /d "%~dp0backend"
if exist "%USERPROFILE%\php-config\php.ini" set "PHPRC=%USERPROFILE%\php-config"
echo [%date% %time%] >> storage\logs\backup.log
php artisan pos:backup >> storage\logs\backup.log 2>&1
echo Backup finished. See backend\storage\logs\backup.log
