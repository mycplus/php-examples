# PHP and SFTP

Exchanges files with an SFTP server: check of the server key, safe uploads and downloads, nightly job with retry. For PHP 8.3 and newer with phpseclib 4.

| Path | Content |
|---|---|
| `src/connect.php` | Connects, compares the fingerprint, logs in with a key or password |
| `src/transfer.php` | Upload and download under a temporary name, list of finished files, retry |
| `bin/nightly.php` | Job for cron: fetches new files and sends your own |
| `examples/basics.php` | List, upload, download, rename, delete |
| `examples/ssh2.php` | The same with the ssh2 extension. Needs `sha1_fingerprint` in the settings |
| `config.example.php` | Settings. Copy it to `config.php` |

## Use it

```bash
composer install
ssh-keyscan -t ed25519 sftp.example.com | ssh-keygen -lf -
cp config.example.php config.php
php examples/basics.php config.php
```

Compare the fingerprint of the second command with the one you received from the owner of the server, then write it into `config.php`.

## Tests on Linux or in WSL

```bash
sudo apt install composer unzip openssh-server php8.5-cli php8.5-mbstring php8.5-xml
bash tests/local.sh php8.5
```

The tests start their own SSH server on port 2222. It is reachable only from the same computer and stops at the end. If you do not want the SSH service of the system package to run, switch it off with `sudo systemctl disable --now ssh`.
