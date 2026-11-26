@echo off
rem Stops the Coffee Shop POS started by start-pos.bat (closes its two windows).
taskkill /fi "WINDOWTITLE eq POS API*" /t /f >nul 2>&1
taskkill /fi "WINDOWTITLE eq POS Website*" /t /f >nul 2>&1
echo Coffee Shop POS stopped.
timeout /t 2 >nul
