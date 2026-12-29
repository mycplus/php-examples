#!/usr/bin/env bash
# Starts a private SSH server on port 2222 and runs all tests.
# Usage: bash tests/run.sh [php]     Composer must have installed vendor/ before
set -eu
cd "$(dirname "$0")/.."
php="${1:-php}"
sshd=$(PATH=$PATH:/usr/sbin command -v sshd) || { echo "OpenSSH server not found. Install it with: sudo apt install openssh-server"; exit 1; }
export WORK="$(mktemp -d)" SFTP_USER="$(id -un)"
mkdir -p "$WORK/remote/outgoing" "$WORK/remote/incoming" "$WORK/in" "$WORK/out/sent"
ssh-keygen -q -t ed25519 -N '' -f "$WORK/host"
ssh-keygen -q -t ed25519 -N '' -f "$WORK/client"
ssh-keygen -q -t ed25519 -N 'secret words' -f "$WORK/client_encrypted"
cat "$WORK/client.pub" "$WORK/client_encrypted.pub" > "$WORK/authorized"
export FINGERPRINT="$(ssh-keygen -lf "$WORK/host.pub" | awk '{ print $2 }')"
cat > "$WORK/sshd_config" <<CONFIG
Port 2222
ListenAddress 127.0.0.1
HostKey $WORK/host
PidFile $WORK/sshd.pid
AuthorizedKeysFile $WORK/authorized
StrictModes no
UsePAM no
Subsystem sftp internal-sftp
CONFIG
if [ "$(id -u)" = 0 ]; then mkdir -p /run/sshd; fi

"$sshd" -D -f "$WORK/sshd_config" -E "$WORK/sshd.log" & server=$!
"$php" tests/proxy.php 2223 2222 & proxy=$!
trap 'kill $server $proxy 2>/dev/null || true; rm -rf "$WORK"' EXIT
sleep 1
kill -0 $server 2>/dev/null || { echo "The SSH server did not start:"; cat "$WORK/sshd.log"; exit 1; }

"$php" -r 'echo "PHP ", PHP_VERSION, PHP_EOL;'
"$php" tests/run.php
