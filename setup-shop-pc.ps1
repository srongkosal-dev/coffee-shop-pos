<#
  Coffee Shop POS - setup on a shop's Windows PC.

  Run once, after installing SQL Server Express, PHP (+ SQL Server drivers),
  Composer, Node.js and Git (see the install guide):

      powershell -ExecutionPolicy Bypass -File .\setup-shop-pc.ps1

  It configures PHP, writes backend\.env, creates the database and tables,
  creates the owner's admin account, builds the website and adds desktop
  shortcuts. It is safe to run again (it asks before replacing .env).
#>
$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$backend = Join-Path $root 'backend'
$frontend = Join-Path $root 'frontend'

function Step($text) { Write-Host "`n=== $text ===" -ForegroundColor Cyan }
function Ok($text) { Write-Host "  OK  $text" -ForegroundColor Green }
function Fail($text) { Write-Host "  !!  $text" -ForegroundColor Red; Read-Host 'Press Enter to close'; exit 1 }
function Ask($text, $default) {
  $answer = Read-Host "$text [$default]"
  if ([string]::IsNullOrWhiteSpace($answer)) { return $default } else { return $answer.Trim() }
}
function YesNo($text, $default = 'y') { return (Ask "$text (y/n)" $default) -match '^[yY]' }

# ------------------------------------------------------------------ 1. tools
Step '1/7 Checking the programs'
foreach ($tool in 'php', 'composer', 'node', 'npm') {
  if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) { Fail "$tool is not installed or not in PATH. Install it first (see the guide)." }
  Ok $tool
}

# ------------------------------------------------------------------ 2. php.ini
Step '2/7 Configuring PHP'
$needed = 'openssl', 'mbstring', 'fileinfo', 'curl', 'zip', 'gd', 'intl', 'pdo_sqlsrv', 'sqlsrv'
$modules = (& php -m) -join "`n"
$missing = $needed | Where-Object { $modules -notmatch "(?m)^$_\s*$" }
if ($missing) {
  $phpDir = Split-Path (Get-Command php).Source
  $extDir = Join-Path $phpDir 'ext'
  $sqlsrv = Get-ChildItem $extDir -Filter 'php_sqlsrv_*_ts_x64.dll' -ErrorAction SilentlyContinue | Select-Object -First 1
  $pdoSqlsrv = Get-ChildItem $extDir -Filter 'php_pdo_sqlsrv_*_ts_x64.dll' -ErrorAction SilentlyContinue | Select-Object -First 1
  if (-not $sqlsrv -or -not $pdoSqlsrv) { Fail "Copy php_sqlsrv_XX_ts_x64.dll and php_pdo_sqlsrv_XX_ts_x64.dll (matching your PHP) into $extDir, then run this again." }

  $template = Join-Path $phpDir 'php.ini-production'
  $ini = Get-Content $template
  $ini = $ini -replace '^;\s*extension_dir = "ext"', "extension_dir = `"$extDir`""
  foreach ($e in 'curl', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_sqlite', 'zip') { $ini = $ini -replace "^;extension=$e\s*$", "extension=$e" }
  $ini += '', '; Microsoft SQL Server drivers', "extension=$($sqlsrv.BaseName -replace '^php_', '')", "extension=$($pdoSqlsrv.BaseName -replace '^php_', '')"

  $target = Join-Path $phpDir 'php.ini'
  try { Set-Content -Path $target -Value $ini -Encoding ASCII; Ok "Wrote $target" }
  catch {
    $userDir = Join-Path $env:USERPROFILE 'php-config'
    New-Item -ItemType Directory -Force $userDir | Out-Null
    $target = Join-Path $userDir 'php.ini'
    Set-Content -Path $target -Value $ini -Encoding ASCII
    [Environment]::SetEnvironmentVariable('PHPRC', $userDir, 'User')
    $env:PHPRC = $userDir
    Ok "Wrote $target (PHP folder is read-only; using PHPRC)"
  }
  $modules = (& php -m) -join "`n"
  $still = $needed | Where-Object { $modules -notmatch "(?m)^$_\s*$" }
  if ($still) { Fail "Still missing PHP extensions: $($still -join ', ')" }
}
Ok 'PHP has all extensions, including the SQL Server drivers'

# ------------------------------------------------------------------ 3. .env
Step '3/7 Database connection'
$envFile = Join-Path $backend '.env'
$writeEnv = $true
if (Test-Path $envFile) { $writeEnv = YesNo 'backend\.env already exists. Replace it?' 'n' }
if ($writeEnv) {
  Write-Host '  SQL Server Express is usually  localhost\SQLEXPRESS  (a full server: localhost)'
  $server = Ask '  SQL Server name' 'localhost\SQLEXPRESS'
  $dbName = Ask '  Database name' 'coffee_pos'
  $useWindows = YesNo '  Use Windows login to SQL Server (no SQL password needed)?' 'y'
  $dbUser = ''; $dbPass = ''
  if (-not $useWindows) {
    $dbUser = Ask '  SQL login name' 'sa'
    $secure = Read-Host '  SQL password (hidden)' -AsSecureString
    $dbPass = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure))
  }
  $port = if ($server -match '\\') { '' } else { '1433' }   # named instances use a dynamic port

  $lines = Get-Content (Join-Path $backend '.env.example')
  $set = @{
    'APP_ENV' = 'production'; 'APP_DEBUG' = 'false'; 'APP_URL' = 'http://localhost:4173'
    'DB_CONNECTION' = 'sqlsrv'; 'DB_HOST' = $server; 'DB_PORT' = $port; 'DB_DATABASE' = $dbName
    'DB_USERNAME' = $dbUser; 'DB_PASSWORD' = $dbPass
  }
  $out = foreach ($line in $lines) {
    if ($line -match '^([A-Z_]+)=' -and $set.ContainsKey($Matches[1])) { "$($Matches[1])=$($set[$Matches[1]])" } else { $line }
  }
  $out += '', '# Local SQL Server uses a self-signed certificate', 'DB_ENCRYPT=yes', 'DB_TRUST_SERVER_CERTIFICATE=true'
  [IO.File]::WriteAllLines($envFile, $out, (New-Object Text.UTF8Encoding $false))
  Ok 'Wrote backend\.env'
}

# ------------------------------------------------------------------ 4. backend
Step '4/7 Installing the backend (needs internet the first time)'
Push-Location $backend
try {
  & composer install --no-dev --optimize-autoloader --no-interaction
  if ($LASTEXITCODE) { Fail 'composer install failed' }
  if ((Get-Content $envFile) -match '^APP_KEY=$') { & php artisan key:generate --force; Ok 'App key created' }
  & php artisan config:clear | Out-Null
  & php artisan pos:create-database; if ($LASTEXITCODE) { Fail 'Could not create the database. Check the SQL Server name and login.' }
  & php artisan migrate --force; if ($LASTEXITCODE) { Fail 'Migrations failed' }
  & php artisan db:seed --class=ReferenceDataSeeder --force
  if (YesNo 'Load the starter menu (coffees, tables, ingredients, drink options)? You can edit it later.' 'y') {
    & php artisan db:seed --class=StarterMenuSeeder --force
  }
  Write-Host "`n  Create the owner's admin account:" -ForegroundColor Yellow
  & php artisan pos:create-admin
  if ($LASTEXITCODE) { Fail 'Admin account was not created. Run: php artisan pos:create-admin' }
} finally { Pop-Location }
Ok 'Backend ready'

# ------------------------------------------------------------------ 5. frontend
Step '5/7 Building the website'
Push-Location $frontend
try {
  & npm install --no-audit --no-fund; if ($LASTEXITCODE) { Fail 'npm install failed' }
  & npm run build; if ($LASTEXITCODE) { Fail 'Website build failed' }
} finally { Pop-Location }
Ok 'Website built'

# ------------------------------------------------------------------ 6. options
Step '6/7 Shortcuts and options'
$shell = New-Object -ComObject WScript.Shell
function Shortcut($path, $target, $description) {
  $lnk = $shell.CreateShortcut($path)
  $lnk.TargetPath = $target; $lnk.WorkingDirectory = $root; $lnk.WindowStyle = 7
  $lnk.IconLocation = "$env:SystemRoot\System32\shell32.dll,13"; $lnk.Description = $description
  $lnk.Save()
}
Shortcut (Join-Path ([Environment]::GetFolderPath('Desktop')) 'Coffee Shop POS.lnk') (Join-Path $root 'start-pos.bat') 'Start the Coffee Shop POS'
Ok 'Desktop icon "Coffee Shop POS"'

if (YesNo 'Start the POS automatically when Windows starts?' 'y') {
  Shortcut (Join-Path ([Environment]::GetFolderPath('Startup')) 'Coffee Shop POS.lnk') (Join-Path $root 'start-pos.bat') 'Start the Coffee Shop POS'
  Ok 'Starts with Windows'
}
if (YesNo 'Let phones/tablets on the shop Wi-Fi open the POS?' 'y') {
  Set-Content (Join-Path $root 'lan-access.txt') 'Delete this file to allow only this PC.'
  $ip = (Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notmatch '^(127|169\.254)\.' } | Select-Object -First 1).IPAddress
  Ok "Other devices: http://$($ip):4173  (allow Node.js when Windows Firewall asks)"
}
if (YesNo 'Back up the database every evening at 21:00?' 'y') {
  & schtasks /Create /F /SC DAILY /ST 21:00 /TN 'Coffee Shop POS backup' /TR "`"$(Join-Path $root 'backup-db.bat')`"" | Out-Null
  Ok 'Daily backup at 21:00 (keeps the last 7 days)'
}

# ------------------------------------------------------------------ 7. done
Step '7/7 Done'
Write-Host '  Double-click "Coffee Shop POS" on the desktop and sign in with the admin account you just created.' -ForegroundColor Green
Read-Host 'Press Enter to close'
