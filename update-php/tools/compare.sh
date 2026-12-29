#!/usr/bin/env bash
# Runs every file of a folder with several PHP versions.
# Usage: tools/compare.sh legacy php7.4 php8.5 /opt/php86/bin/php
set -u
folder=$1
shift
for file in "$folder"/*.php; do
    echo "== $(basename "$file")"
    for php in "$@"; do
        version=$("$php" -r 'echo PHP_VERSION;')
        output=$("$php" -d display_errors=stdout -d html_errors=0 -d error_reporting=-1 "$file" 2>/dev/null)
        code=$?
        printf '%-8s exit %-3s %s\n' "$version" "$code" "$(echo "$output" | sed '/^$/d;/^Stack trace/d;/^#/d;/^  thrown/d' | tr '\n' ' ')"
    done
done
