# Local dev runner for PunchoutFrog (Windows).
# Brings the app up from a clean checkout, then starts the dev server.
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')

if (-not (Test-Path 'vendor')) { composer install }
if (-not (Test-Path '.env'))   { Copy-Item '.env.example' '.env'; php artisan key:generate }

# SQLite (the default) needs the database file to exist.
if ((Select-String -Path '.env' -Pattern '^DB_CONNECTION=sqlite' -Quiet) -and -not (Test-Path 'database\database.sqlite')) {
    New-Item -ItemType File 'database\database.sqlite' | Out-Null
}

php artisan migrate --force
php artisan serve --host=127.0.0.1 --port=8000
