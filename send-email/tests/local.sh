#!/usr/bin/env bash
# Starts Mailpit and runs all tests, for example in WSL.
# Usage: bash tests/local.sh php8.5
#
# The tests run in a copy under ~/.cache, because Composer often fails to
# unpack packages on a Windows drive such as /mnt/d.
set -eu
source=$(cd "$(dirname "$0")/.." && pwd)
php=$(command -v "${1:-php}") || { echo "PHP not found: ${1:-php}"; exit 1; }
composer=$(command -v composer) || { echo "Composer not found. Install it with: sudo apt install composer unzip"; exit 1; }

work=${XDG_CACHE_HOME:-$HOME/.cache}/php-examples-send-email
mkdir -p "$work"
cp -r "$source/composer.json" "$source/src" "$source/examples" "$source/tests" "$work/"
cd "$work"

"$php" --version | head -1
"$php" "$composer" update --no-interaction --no-progress --quiet
[ -f vendor/autoload.php ] || { echo "Composer did not finish. Delete $work and try again."; exit 1; }
"$php" "$composer" show 2>/dev/null | grep -E '^(phpmailer/phpmailer|symfony/mailer) ' | awk '{ print $1, $2 }'

mailpit=$(command -v mailpit || true)
if [ -z "$mailpit" ]; then
    mailpit=$work/mailpit
    if [ ! -x "$mailpit" ]; then
        curl -fsSL https://github.com/axllent/mailpit/releases/latest/download/mailpit-linux-amd64.tar.gz | tar xz -C "$work" mailpit
    fi
fi
"$mailpit" --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025 > "$work/mailpit.log" 2>&1 &
server=$!
trap 'kill $server 2>/dev/null; wait $server 2>/dev/null || true' EXIT
for _ in $(seq 20); do
    curl -fs http://127.0.0.1:8025/readyz > /dev/null && break
    sleep 0.5
done
kill -0 $server 2>/dev/null || { echo "Mailpit did not start:"; tail -3 "$work/mailpit.log"; exit 1; }
"$php" tests/run.php
