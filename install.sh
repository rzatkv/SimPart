#!/usr/bin/env bash
# SimPart backend — cPanel shared-host installer.
#
# Usage (cPanel Terminal or SSH, from the app root):
#   bash install.sh
#
# What it does:
#   1. Checks PHP >= 8.2 and the required extensions.
#   2. Checks MySQL connectivity with the .env credentials.
#   3. Copies .env.example -> .env if .env is missing (never overwrites).
#   4. Generates APP_KEY if empty.
#   5. Runs migrations + seeders, creates the storage symlink.
#   6. Makes storage/ and bootstrap/cache writable.
#
# It does NOT require root, Docker, Redis, queue workers or cron.
# It does NOT overwrite an existing .env.

set -euo pipefail
cd "$(dirname "$0")"

fail() { echo "ERROR: $*" >&2; exit 1; }
info() { echo "--> $*"; }

# --- 1. PHP version + extensions -------------------------------------------
command -v php >/dev/null 2>&1 || fail "PHP is not installed or not in PATH. Select PHP 8.2+ in cPanel (MultiPHP Manager)."

PHP_OK="$(php -r 'echo version_compare(PHP_VERSION, "8.2.0", ">=") ? "yes" : "no";')"
[ "$PHP_OK" = "yes" ] || fail "PHP >= 8.2 is required (found $(php -r 'echo PHP_VERSION;'))."

REQUIRED_EXT="mbstring openssl pdo_mysql intl tokenizer xml ctype json bcmath fileinfo"
MISSING_EXT=""
for ext in $REQUIRED_EXT; do
    php -m | grep -qi "^${ext}$" || MISSING_EXT="$MISSING_EXT $ext"
done
[ -z "$MISSING_EXT" ] || fail "Missing PHP extensions:$MISSING_EXT — enable them in cPanel (Select PHP Version > Extensions)."

info "PHP $(php -r 'echo PHP_VERSION;') OK, required extensions present."

# --- 2. Vendor dependencies -------------------------------------------------
if [ ! -f vendor/autoload.php ]; then
    if command -v composer >/dev/null 2>&1; then
        info "vendor/ missing — running composer install..."
        composer install --no-dev --optimize-autoloader --no-interaction || fail "composer install failed."
    else
        fail "vendor/ is missing and composer is not available. Upload the vendor/ directory or run: composer install --no-dev"
    fi
fi

# --- 3. .env (never overwrite) ----------------------------------------------
if [ ! -f .env ]; then
    [ -f .env.example ] || fail ".env.example is missing; cannot create .env."
    cp .env.example .env
    info "Created .env from .env.example — EDIT IT NOW with your database credentials, then re-run this script."
    echo "    Required in .env: DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL"
    exit 0
fi
info ".env exists (kept as-is)."

# --- 4. APP_KEY --------------------------------------------------------------
if ! grep -qE '^APP_KEY=[A-Za-z0-9:_+/=-]{16,}' .env; then
    info "APP_KEY is empty — generating..."
    php artisan key:generate --force || fail "key:generate failed."
else
    info "APP_KEY is set."
fi

# --- 5. MySQL connectivity (uses the .env credentials) -----------------------
info "Checking MySQL connectivity..."
php artisan db:show >/dev/null 2>&1 || fail "Cannot connect to MySQL with the .env credentials. Check DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env (and that the database + user exist in cPanel > MySQL Databases)."

# --- 6. Storage directories ---------------------------------------------------
mkdir -p storage/app/public/slides storage/app/private/tickets
info "Storage directories ready (slides: storage/app/public/slides, ticket attachments: storage/app/private/tickets)."

# --- 7. Migrations + seeders --------------------------------------------------
info "Running migrations + seeders..."
php artisan migrate --force --seed || fail "migrate --seed failed. See the error above (often a database permission problem)."

# --- 8. Public storage symlink ------------------------------------------------
if [ ! -L public/storage ]; then
    php artisan storage:link || fail "storage:link failed."
    info "Created public/storage symlink."
else
    info "public/storage symlink already exists."
fi

# --- 9. Writable directories ---------------------------------------------------
chmod -R 775 storage bootstrap/cache 2>/dev/null || true
for dir in storage storage/app storage/logs storage/framework bootstrap/cache; do
    [ -w "$dir" ] || echo "WARNING: $dir is not writable — fix permissions in cPanel File Manager (775) or run: chmod -R 775 storage bootstrap/cache"
done

# --- 10. Clear stale config ----------------------------------------------------
php artisan config:clear >/dev/null 2>&1 || true

# --- 11. Lock the web installer ------------------------------------------------
# The /install wizard refuses to run once this file exists; the SSH install
# is complete at this point, so lock it too.
touch storage/install.lock
info "Web installer locked (storage/install.lock)."

echo ""
echo "SimPart backend installed successfully."
echo "  - Check the API: curl \"\$(grep '^APP_URL=' .env | cut -d= -f2)/api/v1/settings\""
echo "  - Slide media goes in storage/app/public/slides/ (video slide first)."
echo "  - No cron job and no queue worker are needed."
