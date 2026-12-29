# PDO and MySQL

| Path | Content |
|---|---|
| `schema.sql` | Tables and sample data of a small shop |
| `src/connect.php` | Connection with safe settings |
| `src/products.php` | Search, sorting, pages, `IN` list |
| `src/orders.php` | An order as a transaction |
| `src/structure.php` | Lists tables and columns |
| `examples/crud.php` | Insert, read, change, delete |
| `examples/table-viewer.php` | Shows the structure of all tables in the browser |
| `tests/run.php` | Tests, including SQL injection and 20 buyers at once |

## Run the tests on Linux or in WSL

```bash
sudo apt install php8.5-cli php8.5-mysql mariadb-server
bash tests/local.sh php8.5
```

The script starts its own MariaDB server on port 3399 with its data in `~/.cache`. It does not touch other databases on the computer.

To use your own server, set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASSWORD`. **The tests delete and create the tables of `schema.sql`, so give them an empty database.**
