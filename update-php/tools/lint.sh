#!/usr/bin/env bash
# Checks the syntax of all PHP files with one PHP version.
# Usage: tools/lint.sh php8.5 /path/to/project
find "$2" -name '*.php' -not -path '*/vendor/*' -exec "$1" -d display_errors=stdout -l {} \; 2>/dev/null |
    sed '/^No syntax errors/d;/^$/d;/^Errors parsing/d'
