#!/usr/bin/env bash
# Sets up a throwaway demo copy with sample data (SQLite, SMS written to the log).
# Used by GitHub Codespaces; also works on any machine with PHP 8.3 + Composer.
set -euo pipefail
cd "$(dirname "$0")/.."

composer install --no-interaction --prefer-dist
[ -f .env ] || cp .env.example .env
php artisan key:generate --force
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
grep -q '^ADMIN_PASSWORD=.\+' .env || sed -i 's/^ADMIN_PASSWORD=.*/ADMIN_PASSWORD=demo12345/' .env
if [ -n "${CODESPACE_NAME:-}" ]; then
  url="https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
  sed -i "s#^APP_URL=.*#APP_URL=${url}#" .env
  grep -q '^TRUSTED_PROXIES=' .env || echo 'TRUSTED_PROXIES=*' >> .env
fi
touch database/database.sqlite
php artisan migrate:fresh --force
php artisan db:seed --force
php artisan db:seed --class=DemoSeeder --force

echo
echo "Ready. Run: php artisan serve --host=0.0.0.0 --port=8000"
echo "Admin: admin@narcissussanaa.net / demo12345"
echo "Accountant: accountant@demo.test · Reception: reception@demo.test · Staff app (/staff): housekeeping@demo.test, supervisor@demo.test — password demo12345"
