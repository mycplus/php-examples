# Prime numbers in PHP

[![prime-numbers](https://github.com/mycplus/php-examples/actions/workflows/prime-numbers.yml/badge.svg)](https://github.com/mycplus/php-examples/actions/workflows/prime-numbers.yml)

Companion code for [Prime Number Programs in C, C++, Java, Python, C#, PHP and JavaScript](https://www.mycplus.com/computer-science/algorithms/prime-number-program/) on MYCPLUS: a primality test by trial division up to the square root, and the Sieve of Eratosthenes. The same program exists in seven languages and every version prints the same output.

| File | What it is |
| --- | --- |
| `primes.php` | `is_prime()`, a string-based sieve and the demo |
| `tests/test_primes.php` | Dependency-free tests |

Requires PHP 8.2 or later on a 64-bit build (`PHP_INT_SIZE` 8); the tests check this.

## Build and test

```sh
php primes.php
php tests/test_primes.php
```

## What the build checks

- Runs on PHP 8.2 to 8.4, on Linux and Windows; `php -l` reports no syntax errors.
- Trial division agrees with the sieve on every number below 200,000.
- Known primes (including 2147483647, 1000000007 and 999999999989) and composites (including negatives, 0, 1, squares of primes and Carmichael numbers 561 and 1105) are classified correctly.
- The sieve reproduces the published prime counts: 168 below 1,000, 78,498 below 1,000,000 and 664,579 below 10,000,000.
- The demo prints exactly `tests/expected/primes.txt`, the same file in all seven repositories.
