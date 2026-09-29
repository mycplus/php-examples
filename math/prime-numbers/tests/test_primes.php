<?php
// Dependency-free tests: php tests/test_primes.php
declare(strict_types=1);

require __DIR__ . '/../primes.php';

$failures = 0;
function check(bool $ok, string $what): void
{
    global $failures;
    if (!$ok) {
        fwrite(STDERR, "CHECK failed: $what\n");
        $failures++;
    }
}

check(PHP_INT_SIZE === 8, 'needs 64-bit integers');
foreach ([2, 3, 5, 7, 11, 13, 97, 7919, 1000003, 2147483647, 1000000007, 999999999989] as $p) {
    check(is_prime($p), "$p is prime");
}
foreach ([PHP_INT_MIN, -7, -1, 0, 1, 4, 6, 9, 25, 49, 91, 121, 561, 1105, 7917,
          1000003 * 1000003, 1000003 * 1000033, 2147483647 * 2] as $c) {
    check(!is_prime($c), "$c is not prime");
}

$flags = sieve(200000);
for ($k = 0; $k < 200000; $k++) {
    if (is_prime($k) !== ($flags[$k] === '1')) {
        check(false, "trial division and sieve disagree at $k");
        break;
    }
}

foreach ([[0, 0], [1, 0], [2, 0], [3, 1], [10, 4], [100, 25],
          [1000, 168], [1000000, 78498], [10000000, 664579]] as [$limit, $count]) {
    check(count_primes_below($limit) === $count, "pi below $limit");
}

ob_start();
main();
$out = (string) ob_get_clean();
$expected = str_replace("\r", '', (string) file_get_contents(__DIR__ . '/expected/primes.txt'));
check($out === $expected, 'demo output');

if ($failures !== 0) {
    fwrite(STDERR, "$failures check(s) failed\n");
    exit(1);
}
echo "primes: all tests passed\n";
