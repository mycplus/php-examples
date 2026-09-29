<?php
// primes.php - test one number for primality, and list primes with the
// Sieve of Eratosthenes. Run: php primes.php
declare(strict_types=1);

// Trial division by 2, 3 and then 6k - 1 and 6k + 1 up to sqrt(n).
// $i <= intdiv($n, $i) is the overflow-safe form of $i * $i <= $n.
function is_prime(int $n): bool
{
    if ($n < 2) {
        return false;
    }
    if ($n < 4) {
        return true;                            // 2 and 3
    }
    if ($n % 2 === 0 || $n % 3 === 0) {
        return false;
    }
    for ($i = 5; $i <= intdiv($n, $i); $i += 6) {
        if ($n % $i === 0 || $n % ($i + 2) === 0) {
            return false;
        }
    }
    return true;
}

// A string of $limit bytes: "1" at offset k when k is prime. One byte per
// number costs far less memory than a PHP array of booleans.
function sieve(int $limit): string
{
    $flags = str_repeat('1', $limit);
    for ($k = 0; $k < min($limit, 2); $k++) {
        $flags[$k] = '0';                       // 0 and 1
    }
    for ($p = 2; $limit > 0 && $p <= intdiv($limit - 1, $p); $p++) {
        if ($flags[$p] === '0') {
            continue;
        }
        for ($m = $p * $p; $m < $limit; $m += $p) {
            $flags[$m] = '0';
        }
    }
    return $flags;
}

function count_primes_below(int $limit): int
{
    return substr_count(sieve($limit), '1');
}

function main(): void
{
    $flags = sieve(100);
    $list = [];
    for ($k = 0; $k < 100; $k++) {
        if ($flags[$k] === '1') {
            $list[] = $k;
        }
    }
    echo 'primes below 100: ', implode(' ', $list), "\n";
    echo 'primes below 1000: ', count_primes_below(1000), "\n";
    echo 'primes below 1000000: ', count_primes_below(1000000), "\n";
    $parts = [];
    foreach ([-7, 0, 1, 2, 91, 97] as $n) {
        $parts[] = $n . ' ' . (is_prime($n) ? 'true' : 'false');
    }
    echo 'is_prime: ', implode(', ', $parts), "\n";
    echo 'is_prime(2147483647) = ', is_prime(2147483647) ? 'true' : 'false', "\n";
    echo 'is_prime(1000000007) = ', is_prime(1000000007) ? 'true' : 'false', "\n";
}

if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    main();
}
