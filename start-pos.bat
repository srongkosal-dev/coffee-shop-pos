@echo off
rem ================================================================
rem  Coffee Shop POS - one click start.
rem  Starts the API and the website in the background (minimized windows)
rem  and opens http://localhost:4173 in your browser.
rem  To stop: double-click stop-pos.bat (or close the two minimized windows).
rem ================================================================
cd /d "%~dp0"
title Coffee Shop POS

rem Already running? Just open the browser.
powershell -NoProfile -Command "try { (Invoke-WebRequest http://127.0.0.1:4173 -UseBasicParsing -TimeoutSec 2) | Out-Null; exit 0 } catch { exit 1 }"
if %errorlevel%==0 (
  start "" http://localhost:4173
  exit /b 0
)

echo Starting the Coffee Shop POS, please wait...

rem 1. The Laravel API (port 8000), with the PHP settings for SQL Server.
start "POS API" /min cmd /c "set PHPRC=%USERPROFILE%\php-config&& cd /d "%~dp0backend" && php artisan serve --host=127.0.0.1 --port=8000"

rem 2. Build the latest website (a few seconds), then serve it (port 4173).
echo Building the website...
pushd frontend
call npm run build >nul 2>&1
popd
start "POS Website" /min cmd /c "cd /d "%~dp0frontend" && npm run preview"

rem 3. Wait until the website answers, then open it.
powershell -NoProfile -Command "for ($i=0; $i -lt 40; $i++) { try { (Invoke-WebRequest http://127.0.0.1:4173 -UseBasicParsing -TimeoutSec 2) | Out-Null; break } catch { Start-Sleep -Milliseconds 500 } }"
start "" http://localhost:4173
exit /b 0
