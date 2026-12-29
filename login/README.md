# PHP login system

Registration by mail link, login, logout, new password, "stay logged in", limits for wrong attempts. Plain PHP without packages, for PHP 8.3 and newer.

| Path | Content |
|---|---|
| `schema-mysql.sql`, `schema-sqlite.sql` | Tables for users, tokens and attempts |
| `src/accounts.php` | Register, check the login, set a password |
| `src/passwords.php` | Password rules and the check against stolen passwords |
| `src/session.php`, `src/remember.php` | Session, CSRF token, long-lived cookie |
| `src/tokens.php`, `src/limits.php`, `src/ip.php` | Links in mails, attempts, IP ranges |
| `public/` | The pages. Only this folder belongs in the web root |
| `extras/` | Block IP addresses, random numbers, MD5 migration, daily cleanup |
| `tests/run.php` | Tests that attack the running pages |

## Try it

```bash
cd login
php -S localhost:8000 -t public
```

Open <http://localhost:8000/register.php>. Mails are written to `login-example-mails.txt` in the temp folder (`/tmp` on Linux), so copy the link from there. The accounts are in an SQLite file next to it.

## Settings

| Variable | Meaning |
|---|---|
| `SITE_URL` | Address of the site, for example `https://www.example.com`. With https the cookies get the Secure flag |
| `DB_DSN`, `DB_USER`, `DB_PASSWORD` | Database, for example `mysql:host=127.0.0.1;dbname=site;charset=utf8mb4` |

Before you use it on a real site, replace `send_mail()` in `src/mail.php` with a real mailer such as the one in [send-email](../send-email).

## Tests on Linux or in WSL

```bash
sudo apt install php8.5-cli php8.5-sqlite3 php8.5-mbstring
bash tests/run.sh php8.5
```
