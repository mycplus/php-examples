#!/usr/bin/env bash
# Usage: bash tests/run.sh [php]     Optional: DB_DSN, DB_USER, DB_PASSWORD for MySQL
# All test files are created in a temporary folder and deleted at the end.
set -u
cd "$(dirname "$0")/.."
php="${1:-php}"
driver=pdo_sqlite
[ -n "${DB_DSN:-}" ] && driver=pdo_mysql
for extension in gd exif fileinfo mbstring "$driver"; do
    "$php" -r 'exit(extension_loaded($argv[1]) ? 0 : 1);' "$extension" || { echo "PHP extension missing: $extension"; exit 1; }
done
work="$(mktemp -d)"
mkdir "$work/sessions" "$work/files"
export UPLOAD_FOLDER="$work/files"

"$php" -d session.save_path="$work/sessions" -d upload_max_filesize=1M -d post_max_size=3M \
    -S 127.0.0.1:8099 -t public >"$work/web.log" 2>&1 & web=$!
trap 'kill $web 2>/dev/null; rm -rf "$work"' EXIT
sleep 1

"$php" -r 'echo "PHP ", PHP_VERSION, PHP_EOL;'
"$php" tests/run.php
result=$?
if grep -E 'PHP (Warning|Deprecated|Notice|Fatal|Parse)' "$work/web.log" | grep -v 'POST Content-Length'; then
    echo 'FAIL  PHP reported problems'
    result=1
fi
exit $result
