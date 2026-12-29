#!/usr/bin/env bash
# Tests check.php against a running database.
# Usage: bash test.sh php8.5 user password port
cd "$(dirname "$0")" || exit 1
php=$1 user=$2 password=$3 port=$4
failed=0

expect() {
    if grep -qF "$1" <<< "$2"; then echo "ok    $1"; else echo "FAIL  $1"; echo "$2"; failed=1; fi
}

expect "works, server version" "$(echo "$password" | "$php" check.php "$user" "$port" http://127.0.0.1:1/ 2>&1)"
expect "error 1045" "$(echo wrong | "$php" check.php "$user" "$port" http://127.0.0.1:1/ 2>&1)"
expect "nothing listens on port 1" "$("$php" check.php "$user" 1 http://127.0.0.1:1/ 2>&1)"
expect "no answer" "$("$php" check.php "$user" 1 http://127.0.0.1:1/ 2>&1)"

router=$(mktemp)
echo '<?php http_response_code($_SERVER["REQUEST_URI"] === "/found" ? 200 : ($_SERVER["REQUEST_URI"] === "/closed" ? 403 : 404)); echo "hello";' > "$router"
"$php" -S 127.0.0.1:8391 "$router" > /dev/null 2>&1 &
server=$!
sleep 1
expect "answers with status 200" "$("$php" check.php "$user" 1 http://127.0.0.1:8391/found 2>&1)"
expect "this address does not exist" "$("$php" check.php "$user" 1 http://127.0.0.1:8391/none.txt 2>&1)"
expect "refuses access" "$("$php" check.php "$user" 1 http://127.0.0.1:8391/closed 2>&1)"
kill $server
rm "$router"

[ $failed -eq 0 ] && echo "All tests passed"
exit $failed
