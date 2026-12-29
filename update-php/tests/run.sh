#!/usr/bin/env bash
# Checks all examples with one PHP version.
# Usage: tests/run.sh php8.5
cd "$(dirname "$0")/.." || exit 1
php=${1:-php}
branch=$("$php" -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')
column=$(awk -v b="$branch" 'NR == 1 { for (i = 2; i <= NF; i++) if ($i == b) print i }' tests/expected.txt)
if [ -z "$column" ]; then
    echo "No expected results for PHP $branch"
    exit 1
fi

run() {
    output=$("$php" -d display_errors=stdout -d html_errors=0 -d error_reporting=-1 -d log_errors=0 "$1" 2>&1)
    if [ $? -ne 0 ]; then
        status=stops
    elif echo "$output" | grep -qE '^(Deprecated|Warning|Notice):'; then
        status=message
    else
        status=works
    fi
}

failed=0
while read -r name rest; do
    [ "$name" = file ] && continue
    expected=$(echo "$name $rest" | awk -v c="$column" '{ print $c }')
    run "legacy/$name.php"
    if [ "$status" != "$expected" ]; then
        echo "legacy/$name: expected $expected, got $status"
        failed=1
    fi
    run "fixed/$name.php"
    if [ "$status" != works ]; then
        echo "fixed/$name: $output"
        failed=1
    fi
done < tests/expected.txt

lines=$("$php" tools/find-old-code.php legacy | tail -1)
[ "$lines" = "7 places to check" ] || { echo "find-old-code: $lines"; failed=1; }
"$php" tools/server-check.php | grep -q "^PHP version  *$branch" || { echo "server-check failed"; failed=1; }

[ $failed -eq 0 ] && echo "PHP $branch: all examples behave as described"
exit $failed
