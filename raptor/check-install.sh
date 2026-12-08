#!/usr/bin/env bash
# Read-only checks. Never print credentials or configuration contents.
set -uo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.." || exit 1
failed=0
check() {
    local label="$1"; shift
    if "$@" >/dev/null 2>&1; then
        printf 'PASS  %s\n' "$label"
    else
        printf 'FAIL  %s\n' "$label"
        failed=1
    fi
}
check 'PHP and required extensions' php -r '
if (version_compare(PHP_VERSION, "8.2.0", "<")) exit(1);
foreach (["bcmath","curl","gd","mbstring","pdo_mysql","openssl","sodium","xml","zip","posix"] as $e) if (!extension_loaded($e)) exit(1);'
check 'Composer dependencies installed' test -f vendor/autoload.php
check 'Application environment file exists' test -f .env
check 'Compiled frontend manifest exists' test -f public/assets/manifest.json
check 'Raptor emblem exists' test -f public/raptor/emblem.png
check 'Laravel starts and routes load' php artisan route:list --path=auth
check 'PHP dependency platform requirements' composer check-platform-reqs --no-dev
if command -v systemctl >/dev/null; then
    check 'Queue worker is running' systemctl is-active --quiet pteroq
    check 'Redis is running' systemctl is-active --quiet redis-server
fi
printf '\nThis does not test database migrations, email, TLS, game servers or third-party extensions.\n'
exit "$failed"
