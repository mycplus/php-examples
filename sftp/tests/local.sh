#!/usr/bin/env bash
# Installs phpseclib and runs all tests, for example in WSL.
# Usage: bash tests/local.sh php8.5
#
# The tests run in a copy under ~/.cache, because Composer often fails to
# unpack packages on a Windows drive such as /mnt/d.
set -eu
source=$(cd "$(dirname "$0")/.." && pwd)
php=$(command -v "${1:-php}") || { echo "PHP not found: ${1:-php}"; exit 1; }
composer=$(command -v composer) || { echo "Composer not found. Install it with: sudo apt install composer unzip"; exit 1; }

work=${XDG_CACHE_HOME:-$HOME/.cache}/php-examples-sftp
mkdir -p "$work"
cp -r "$source/composer.json" "$source/src" "$source/bin" "$source/examples" "$source/tests" "$work/"
cd "$work"
"$php" "$composer" update --no-interaction --no-progress --quiet
[ -f vendor/autoload.php ] || { echo "Composer did not finish. Delete $work and try again."; exit 1; }
"$php" "$composer" show 2>/dev/null | grep '^phpseclib/' | awk '{ print $1, $2 }'
bash tests/run.sh "$php"
