@echo off
rem ================================================================
rem  Share the Coffee Shop POS with a temporary public link.
rem  The link works only while this PC is on and these windows stay open.
rem  Stop sharing: press Ctrl+C here, then close the other two windows.
rem ================================================================
cd /d "%~dp0"

if not exist "tools\cloudflared.exe" (
  echo tools\cloudflared.exe is missing. Download cloudflared-windows-amd64.exe
  echo from https://github.com/cloudflare/cloudflared/releases and save it as tools\cloudflared.exe
  pause
  exit /b 1
)

echo [1/3] Starting the Laravel API on port 8000...
start "POS API (keep open)" cmd /k "backend\serve.bat --host=127.0.0.1 --port=8000"

echo [2/3] Building the website and starting it on port 4173...
pushd frontend
call npm run build || (echo Build failed & popd & pause & exit /b 1)
start "POS website (keep open)" cmd /k "npm run preview"
popd

echo [3/3] Opening the public link. Look for a line ending in .trycloudflare.com
echo       Send that address to your friend. Press Ctrl+C to stop sharing.
tools\cloudflared.exe tunnel --no-autoupdate --url http://127.0.0.1:4173
