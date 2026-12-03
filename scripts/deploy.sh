#!/bin/sh
# Runs on BigRock/cPanel every time you press "Deploy HEAD Commit" in
# cPanel > Git Version Control (see .cpanel.yml). No terminal needed.
#
# Everything it prints goes to storage/logs/deploy.log: open it in
# cPanel > File Manager to see what happened.
#
# Before the FIRST deploy, create `.env` in the project folder (copy
# .env.example, fill DB_*, APP_URL, MAIL_*, GOOGLE_*). This script stops with
# a clear message if .env is missing or has no database name.

cd "$(dirname "$0")/.." || exit 1
mkdir -p storage/logs bootstrap/cache
LOG=storage/logs/deploy.log
exec >>"$LOG" 2>&1

echo
echo "=== Deploy $(date '+%Y-%m-%d %H:%M:%S') ==="

# 1. PHP 8.3 (the plain `php` command may be older on cPanel)
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
[ -x "$PHP" ] || PHP=$(command -v php)
# Make composer (and the artisan calls it triggers) use the same PHP.
export PATH="$(dirname "$PHP"):$PATH"
echo "PHP: $PHP"
"$PHP" -v | head -1

# 2. .env must exist and be filled in
if [ ! -f .env ]; then
    echo "STOP: .env is missing. Copy .env.example to .env in File Manager and fill it in, then deploy again."
    exit 1
fi
if ! grep -q '^DB_DATABASE=.\+' .env; then
    echo "STOP: DB_DATABASE is empty in .env. Fill DB_DATABASE, DB_USERNAME and DB_PASSWORD, then deploy again."
    exit 1
fi

# 3. Composer (use the server's, or download one)
COMPOSER=$(command -v composer)
if [ -z "$COMPOSER" ]; then
    if [ ! -f composer.phar ]; then
        echo "composer not found, downloading composer.phar"
        curl -sS -o composer-setup.php https://getcomposer.org/installer && "$PHP" composer-setup.php --quiet
        rm -f composer-setup.php
    fi
    COMPOSER="$PHP composer.phar"
fi
echo "Composer: $COMPOSER"
export COMPOSER_HOME="$HOME/.composer"
export COMPOSER_ALLOW_SUPERUSER=1
$COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress || { echo "STOP: composer install failed"; exit 1; }

# 4. App key, only once (changing it would sign everybody out)
grep -q '^APP_KEY=.\+' .env || "$PHP" artisan key:generate --force

# 5. Database tables and the starting data (safe to repeat)
"$PHP" artisan migrate --force || { echo "STOP: migrate failed (check the DB_* values in .env)"; exit 1; }
"$PHP" artisan db:seed --force

# 6. First owner login, once. Put two lines in storage/app/first-admin.txt:
#      line 1: email    line 2: password (8+ characters)
#    The file is deleted after it is used.
FIRST=storage/app/first-admin.txt
if [ -f "$FIRST" ]; then
    EMAIL=$(sed -n '1p' "$FIRST" | tr -d '\r ')
    sed -n '2p' "$FIRST" | tr -d '\r' >storage/app/.first-admin-password
    "$PHP" artisan hennabox:admin "$EMAIL" --password-file=storage/app/.first-admin-password
    rm -f storage/app/.first-admin-password "$FIRST"
fi

# 7. Links and caches
"$PHP" artisan storage:link 2>/dev/null
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan view:cache
"$PHP" artisan queue:restart 2>/dev/null

echo "=== Deploy finished OK ==="
