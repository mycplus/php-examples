#!/usr/bin/env bash
# Starts a private MariaDB server and runs all tests, for example in WSL.
# Usage: bash tests/local.sh php8.5
set -eu
source=$(cd "$(dirname "$0")/.." && pwd)
php=$(command -v "${1:-php}") || { echo "PHP not found: ${1:-php}"; exit 1; }
server=$(PATH=$PATH:/usr/sbin command -v mariadbd) || { echo "MariaDB not found. Install it with: sudo apt install mariadb-server"; exit 1; }
"$php" -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);' || { echo "The pdo_mysql extension is missing. Install the package php8.5-mysql."; exit 1; }

work=${XDG_CACHE_HOME:-$HOME/.cache}/php-examples-pdo-mysql
mkdir -p "$work"
data=$(mktemp -d "$work/data.XXXXXX")
mariadb-install-db --no-defaults --datadir="$data" --auth-root-authentication-method=normal --user="$(id -un)" > "$work/install.log" 2>&1
"$server" --no-defaults --datadir="$data" --port=3399 --socket="$data/socket" --bind-address=127.0.0.1 --user="$(id -un)" > "$work/server.log" 2>&1 &
pid=$!
trap 'kill $pid 2>/dev/null; wait $pid 2>/dev/null || true; rm -r "$data"' EXIT

export DB_HOST=127.0.0.1 DB_PORT=3399 DB_NAME=shop DB_USER=root DB_PASSWORD=
for _ in $(seq 40); do
    "$php" -r 'try { (new PDO("mysql:host=127.0.0.1;port=3399", "root", ""))->exec("CREATE DATABASE IF NOT EXISTS shop CHARACTER SET utf8mb4"); } catch (PDOException) { exit(1); }' && break
    sleep 0.5
done
"$php" "$source/tests/run.php"
