@echo off
rem Double-click this file to choose a new password for the admin account.
rem The password is hidden while you type (that is normal).
cd /d "%~dp0backend"
set "PHPRC=%USERPROFILE%\php-config"
php artisan pos:reset-password admin@coffeepos.test
echo.
pause
