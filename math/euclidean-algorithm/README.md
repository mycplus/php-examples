# Euclidean algorithm in PHP

[![euclidean-algorithm](https://github.com/mycplus/php-examples/actions/workflows/euclidean-algorithm.yml/badge.svg)](https://github.com/mycplus/php-examples/actions/workflows/euclidean-algorithm.yml)

Companion code for [Euclidean Algorithm: GCD Program in C, C++, Java, Python, C#, PHP and JavaScript](https://www.mycplus.com/computer-science/algorithms/euclidean-algorithm/) on MYCPLUS: the greatest common divisor, the least common multiple, the extended Euclidean algorithm and the modular inverse. The same program exists in seven languages and every version prints the same output.

| File | What it is |
| --- | --- |
| `euclid.php` | `gcd()`, `lcm()`, `gcd_all()`, `extended_gcd()`, `mod_inverse()` and the demo |
| `tests/test_euclid.php` | Dependency-free tests |

Requires PHP 8.3 or later on a 64-bit build (`PHP_INT_SIZE` 8); the tests check this. The GMP extension is optional.

## Build and test

```sh
php euclid.php
php tests/test_euclid.php
```

## What the build checks

- Runs on PHP 8.3 to 8.6, on Linux and Windows; `php -l` reports no syntax errors.
- `gcd()` equals the largest common divisor found by trying every divisor, for all pairs up to 120.
- `PHP_INT_MIN` is refused with a `TypeError`, and an LCM that does not fit in an integer throws an `OverflowException`.
- `mod_inverse()` is checked for every modulus from 2 to 200.
- The demo prints exactly `tests/expected/euclid.txt`, the same file in all seven repositories.
