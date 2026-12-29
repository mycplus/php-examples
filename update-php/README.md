# Update PHP

| Path | Content |
|---|---|
| `legacy/` | 16 short pieces of older code that newer PHP versions reject or complain about |
| `fixed/` | The same code, corrected. Runs without messages on PHP 7.4 to 8.6 |
| `tools/server-check.php` | Report of the PHP version, extensions and limits. Deletes itself after one visit in a browser |
| `tools/find-old-code.php` | Lists removed functions, old casts and risky comparisons |
| `tools/lint.sh` | Checks the syntax of a project with a chosen PHP version |
| `tools/compare.sh` | Runs a folder of files with several PHP versions |
| `tests/run.sh` | Compares the result of every file with `tests/expected.txt` |

```bash
php tools/find-old-code.php legacy
tools/lint.sh php legacy
tests/run.sh php
```

The `mbstring` extension is needed for `fixed/10-utf8-encode.php`.
