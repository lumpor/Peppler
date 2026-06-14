#!/usr/bin/env bash
# Local / container dev runner for PunchoutFrog (Linux / macOS).
set -euo pipefail
cd "$(dirname "$0")/.."

[ -d vendor ] || composer install
if [ ! -f .env ]; then cp .env.example .env && php artisan key:generate; fi

# SQLite (the default) needs the database file to exist.
if grep -q '^DB_CONNECTION=sqlite' .env && [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
fi

php artisan migrate --force
php artisan serve --host=0.0.0.0 --port=8000
