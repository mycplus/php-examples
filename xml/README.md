# PHP and XML

Read, change, check and write XML with the tools that come with PHP 8.3 and newer.

| Path | Content |
|---|---|
| `src/load.php` | Loads a file with SimpleXML, clear error messages, check against a schema |
| `src/feed.php` | One product of a Google Merchant feed, with namespaces |
| `src/large.php` | Reads files of any size, element by element |
| `src/write.php` | Writes a sitemap with XMLWriter, removes characters that XML forbids |
| `examples/` | Read, feed, edit. `dom.php` needs PHP 8.4 |
| `data/` | A feed, an order and the schema of the order |

## Try it

```bash
sudo apt install php8.5-cli php8.5-xml php8.5-mbstring
php8.5 examples/read.php
php8.5 tests/run.php
```

The tests also use files that try to read a file of the server or to fill the memory. They contain no real secrets and are deleted at the end.
