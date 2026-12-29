#!/usr/bin/env bash
# Creates an Active Directory domain with Samba in the folder $1 and starts it.
# Needs root and the packages samba, samba-ad-dc, samba-dsdb-modules, winbind and python3-samba.
# Everything stays in that folder. Meant for a test machine without another Samba.
set -eu
folder=$1
dc=dc1.example.test
password='User-Pass-2026!'

grep -q "$dc" /etc/hosts || echo "127.0.0.1 $dc" >> /etc/hosts
mkdir -p "$folder"
cd "$folder"
openssl req -x509 -newkey rsa:2048 -nodes -days 30 -subj '/CN=Test CA' -keyout ca.key -out ca.pem 2> /dev/null
openssl req -newkey rsa:2048 -nodes -subj "/CN=$dc" -keyout dc.key -out dc.csr 2> /dev/null
echo "subjectAltName=DNS:$dc" > extensions
openssl x509 -req -in dc.csr -CA ca.pem -CAkey ca.key -CAcreateserial -days 30 -extfile extensions -out dc.pem 2> /dev/null

tool() { "${PYTHON:-/usr/bin/python3}" "$(command -v samba-tool)" "$@"; }
tool domain provision --targetdir="$folder/domain" --realm=EXAMPLE.TEST --domain=EXAMPLE --server-role=dc \
    --dns-backend=NONE --host-name=dc1 --host-ip=127.0.0.1 --adminpass='Admin-Pass-2026!' > provision.log 2>&1 || { tail -5 provision.log; exit 1; }
config=$folder/domain/etc/smb.conf
sed -i "s#^\[global\]#[global]\n\ttls enabled = yes\n\ttls keyfile = $folder/dc.key\n\ttls certfile = $folder/dc.pem\n\ttls cafile = $folder/ca.pem\n\tinterfaces = lo\n\tbind interfaces only = yes#" "$config"

user() { tool user "$@" -s "$config" > /dev/null; }
group() { tool group "$@" -s "$config" > /dev/null; }
user create webapp 'Service-Pass-1!'
user create anna "$password" --given-name=Anna --surname=Schmidt --mail-address=anna@example.test
user create omar "$password" --given-name=Omar --surname=Khalil --mail-address=omar@example.test
user create zoe "$password" --given-name=Zoé --surname=Ångström
user create locked "$password"
user create expired "$password"
user create newcomer "$password" --must-change-at-next-login
user disable locked
user setexpiry expired --days=-1
group add Editors
group add Website
group addmembers Editors anna
group addmembers Website Editors

samba -D -s "$config"
for _ in $(seq 30); do
    if (exec 3<> /dev/tcp/127.0.0.1/636) 2> /dev/null; then echo "Active Directory is running"; exit 0; fi
    sleep 1
done
echo "Samba did not start"
exit 1
