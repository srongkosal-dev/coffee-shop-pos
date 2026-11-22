@echo off
rem Starts the Laravel API with the right php.ini (SQL Server drivers),
rem even in terminals opened before PHPRC was set.
set "PHPRC=%USERPROFILE%\php-config"
cd /d "%~dp0"
php artisan serve %*
