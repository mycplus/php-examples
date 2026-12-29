#!/usr/bin/env bash
# Usage: bash tests/run.sh [php]     Optional: DB_DSN, DB_USER, DB_PASSWORD for MySQL
set -u
cd "$(dirname "$0")/.."
php="${1:-php}"
driver=pdo_sqlite
[ -n "${DB_DSN:-}" ] && driver=pdo_mysql
for extension in mbstring "$driver"; do
    "$php" -r 'exit(extension_loaded($argv[1]) ? 0 : 1);' "$extension" || { echo "PHP extension missing: $extension"; exit 1; }
done
work="$(mktemp -d)"
export DB_DSN="${DB_DSN:-sqlite:$work/test.sqlite}"
export MAIL_FILE="$work/mails.txt" SITE_URL=http://127.0.0.1:8099 LEAK_SERVICE=http://127.0.0.1:8098/range/

mkdir "$work/sessions"
"$php" -d session.save_path="$work/sessions" -S 127.0.0.1:8099 -t public >"$work/web.log" 2>&1 & web=$!
"$php" -S 127.0.0.1:8098 tests/leak-service.php >"$work/leak.log" 2>&1 & leak=$!
trap 'kill $web $leak 2>/dev/null; rm -rf "$work"' EXIT
sleep 1

"$php" -r 'echo "PHP ", PHP_VERSION, PHP_EOL;'
"$php" tests/run.php
result=$?
if grep -E 'PHP (Warning|Deprecated|Notice|Fatal|Parse)' "$work/web.log"; then
    echo 'FAIL  PHP reported problems'
    result=1
fi
exit $result
