# Base85 in PHP

[![base85](https://github.com/mycplus/php-examples/actions/workflows/base85.yml/badge.svg)](https://github.com/mycplus/php-examples/actions/workflows/base85.yml)

Companion code for [Base85 and Ascii85: Encoder, Decoder and Code in 7 Languages](https://www.mycplus.com/computer-science/algorithms/base85-encoding/) on MYCPLUS. It encodes and decodes three variants: Ascii85 as in PDF files, Z85, and the alphabet of Git. The same program exists in seven languages and every version prints the same output.

| File | What it is |
| --- | --- |
| `base85.php` | `base85_encode()` and `base85_decode()` |
| `demo.php` | Prints the output of the article |
| `tests/test_base85.php` | Tests |
| `tests/vectors.txt` | 400 samples made with the `base64` module of Python |

Requires PHP 8.3 (64-bit) or later.

## Build and test

```sh
php tests/test_base85.php
php demo.php
```

## What the build checks

- PHP 8.3 to 8.6 on Linux and Windows.
- Encoding and decoding agree with all 400 samples in all three variants.
- Wrong characters, a single character at the end and groups above 2^32 - 1 are refused.
- The demo prints exactly `tests/expected/base85.txt`, the same file in all seven repositories.
