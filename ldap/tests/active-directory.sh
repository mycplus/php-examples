#!/usr/bin/env bash
# Tests against the domain that samba-start.sh created in the folder $1.
# Usage: bash tests/active-directory.sh folder [php]
set -eu
cd "$(dirname "$0")/.."
export LDAP_URI=ldaps://dc1.example.test LDAP_CA="$1/ca.pem" LDAP_BASE=DC=example,DC=test
export LDAP_USER=webapp@example.test LDAP_PASSWORD='Service-Pass-1!'
"${2:-php}" tests/run.php active-directory
