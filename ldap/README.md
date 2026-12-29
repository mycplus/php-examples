# PHP with LDAP and Active Directory

Login with a company account, groups and searches, for PHP 8.3 and newer without packages. Works with Active Directory and OpenLDAP.

| Path | Content |
|---|---|
| `config.active-directory.php`, `config.openldap.php` | Settings, read from environment variables |
| `src/ldap.php` | Encrypted connection, bind, search page by page |
| `src/login.php` | Login, groups, the reasons of Active Directory |
| `examples/login.php`, `examples/search.php` | Command line examples |

## Try it with your directory

```bash
export LDAP_URI=ldaps://dc1.example.com LDAP_BASE=DC=example,DC=com
export LDAP_USER=webapp@example.com LDAP_PASSWORD=...
export LDAP_CA=/path/to/company-ca.pem
php examples/search.php config.active-directory.php Smith
php examples/login.php config.active-directory.php anna
```

Failed logins count towards the lockout of the account. Use a test account.

## Tests on Linux or in WSL

```bash
sudo apt install slapd ldap-utils php8.5-cli php8.5-ldap php8.5-mbstring
bash tests/openldap.sh php8.5
```

This starts a private OpenLDAP server on port 6636, reachable only from the same computer, and stops it at the end. The package also starts a server of its own, which you can switch off with `sudo systemctl disable --now slapd`.

The tests with Active Directory create a domain with Samba. They need root and a machine without another Samba, so they are meant for GitHub Actions: see `tests/samba-start.sh` and the workflow.
