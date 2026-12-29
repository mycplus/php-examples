# phpMyAdmin

| Path | Content |
|---|---|
| `check.php` | Finds out why phpMyAdmin does not open or cannot log in |
| `compose.yml` | MariaDB and phpMyAdmin with Docker |

```bash
php check.php                                      # user root, port 3306
php check.php root 3307 http://localhost:8080/     # other port and address
```

On Windows with XAMPP: `C:\xampp\php\php.exe check.php`

Start the containers with `docker compose up -d` and open http://localhost:8080.
