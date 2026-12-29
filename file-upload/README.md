# PHP file upload

Uploads pictures and PDF files, checks the content, saves pictures again without hidden data, and delivers files only to their owner. For PHP 8.3 and newer, without packages.

| Path | Content |
|---|---|
| `src/config.php` | Allowed types, sizes and the storage folder |
| `src/upload.php` | Error messages, checks, saving |
| `src/image.php` | Resizes and turns pictures, saves them as WebP |
| `public/index.php`, `public/upload.js` | Form with progress bar, works without JavaScript too |
| `public/file.php` | Delivers a file to its owner |
| `extras/limits.php` | Shows the limits of your server |
| `extras/uploads.htaccess`, `extras/nginx-uploads.conf` | Rules for a public upload folder |
| `schema-mysql.sql` | Table for MySQL and MariaDB. SQLite needs none |

## Try it

```bash
cd file-upload
php -d upload_max_filesize=10M -d post_max_size=50M -S localhost:8000 -t public
```

Files are saved in `storage/`, outside the web root. The example has no login: `current_user_id()` in `src/config.php` always answers 1. Connect it with your own login, for example the one in [login](../login), before you use it.

## Tests on Linux or in WSL

```bash
sudo apt install php8.5-cli php8.5-gd php8.5-sqlite3 php8.5-mbstring
bash tests/run.sh php8.5
```

The tests send files that imitate attacks. They contain only the line `echo "it", " ran";`, are created in a temporary folder and deleted at the end.
