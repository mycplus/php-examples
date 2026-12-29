#!/usr/bin/env bash
# Starts a private OpenLDAP server on port 6636 and runs the tests.
# Usage: bash tests/openldap.sh [php]     Needs the packages slapd and ldap-utils
set -eu
cd "$(dirname "$0")/.."
php="${1:-php}"
PATH=$PATH:/usr/sbin
command -v slapd > /dev/null || { echo "OpenLDAP not found. Install it with: sudo apt install slapd ldap-utils"; exit 1; }
"$php" -r 'exit(extension_loaded("ldap") ? 0 : 1);' || { echo "PHP extension missing: ldap"; exit 1; }
work=$(mktemp -d)
mkdir "$work/data"
# For localhost the LDAP library compares the certificate with the real name of the computer.
names="DNS:localhost,DNS:$(hostname),DNS:$(hostname -f 2> /dev/null || hostname)"
openssl req -x509 -newkey rsa:2048 -nodes -days 30 -subj '/CN=localhost' -addext "subjectAltName=$names" \
    -keyout "$work/key.pem" -out "$work/cert.pem" 2> /dev/null
hash=$(slappasswd -n -s 'User-Pass-2026!')
service=$(slappasswd -n -s 'Service-Pass-1!')

cat > "$work/slapd.conf" <<CONFIG
include /etc/ldap/schema/core.schema
include /etc/ldap/schema/cosine.schema
include /etc/ldap/schema/inetorgperson.schema
modulepath /usr/lib/ldap
moduleload back_mdb
pidfile $work/slapd.pid
TLSCertificateFile $work/cert.pem
TLSCertificateKeyFile $work/key.pem
database mdb
suffix "dc=example,dc=test"
directory $work/data
access to attrs=userPassword by anonymous auth by * none
access to * by dn.exact="cn=webapp,dc=example,dc=test" read by * none
CONFIG

person() { printf 'dn: uid=%s,ou=people,dc=example,dc=test\nobjectClass: inetOrgPerson\nuid: %s\ncn: %s %s\ngivenName: %s\nsn: %s\nuserPassword: %s\n' "$1" "$1" "$2" "$3" "$2" "$3" "$hash"; }
{
    printf 'dn: dc=example,dc=test\nobjectClass: domain\ndc: example\n\n'
    printf 'dn: ou=people,dc=example,dc=test\nobjectClass: organizationalUnit\nou: people\n\n'
    printf 'dn: cn=webapp,dc=example,dc=test\nobjectClass: organizationalRole\nobjectClass: simpleSecurityObject\ncn: webapp\nuserPassword: %s\n\n' "$service"
    person anna Anna Schmidt; printf 'mail: anna@example.test\n\n'
    person omar Omar Khalil; printf 'mail: omar@example.test\n\n'
    person zoe "$(printf 'Zoé')" "$(printf 'Ångström')" | sed -E 's/^(cn|givenName|sn): (.*)$/printf "%s:: %s\\n" \1 "$(printf %s "\2" | base64 -w0)"/e'; printf '\n'
    printf 'dn: cn=Editors,dc=example,dc=test\nobjectClass: groupOfNames\ncn: Editors\nmember: uid=anna,ou=people,dc=example,dc=test\n'
} > "$work/data.ldif"
slapadd -f "$work/slapd.conf" -l "$work/data.ldif"

slapd -d 0 -f "$work/slapd.conf" -h ldaps://127.0.0.1:6636 & server=$!
trap 'kill $server 2>/dev/null || true; wait $server 2>/dev/null || true; rm -rf "$work"' EXIT
sleep 2
kill -0 $server 2>/dev/null || { echo "The LDAP server did not start"; exit 1; }

export LDAP_URI=ldaps://localhost:6636 LDAP_CA="$work/cert.pem" LDAP_BASE=dc=example,dc=test
export LDAP_USER=cn=webapp,dc=example,dc=test LDAP_PASSWORD='Service-Pass-1!'
"$php" -r 'echo "PHP ", PHP_VERSION, PHP_EOL;'
"$php" tests/run.php openldap
