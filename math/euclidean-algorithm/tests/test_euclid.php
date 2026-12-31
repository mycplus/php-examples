<?php
// Dependency-free tests: php tests/test_euclid.php
declare(strict_types=1);

require __DIR__ . '/../euclid.php';

$failures = 0;
function check(bool $ok, string $what): void
{
    global $failures;
    if (!$ok) {
        fwrite(STDERR, "CHECK failed: $what\n");
        $failures++;
    }
}

function throws(string $class, callable $call): bool
{
    try {
        $call();
        return false;
    } catch (Throwable $e) {
        return $e instanceof $class;
    }
}

check(PHP_INT_SIZE === 8, 'needs 64-bit integers');
check(gcd(48, 18) === 6 && gcd(-48, 18) === 6 && gcd(48, -18) === 6 && gcd(-48, -18) === 6, 'signs');
check(gcd(0, 0) === 0 && gcd(0, 7) === 7 && gcd(-7, 0) === 7, 'zero');
check(gcd(7540113804746346429, 4660046610375530309) === 1, 'Fibonacci pair');
check(throws(TypeError::class, fn() => gcd(PHP_INT_MIN, 6)), 'the smallest integer is refused');

// The definition: the largest number that divides both.
for ($a = 0; $a <= 120; $a++) {
    for ($b = 0; $b <= 120; $b++) {
        $largest = 0;
        for ($d = 1; $d <= 120 && $a + $b > 0; $d++) {
            if ($a % $d === 0 && $b % $d === 0) {
                $largest = $d;
            }
        }
        check(gcd($a, $b) === $largest, "gcd of $a and $b");
        [$g, $x, $y] = extended_gcd($a, $b);
        check($g === $largest && $a * $x + $b * $y === $g, "extended gcd of $a and $b");
    }
}

for ($m = 2; $m <= 200; $m++) {
    for ($a = -200; $a <= 200; $a++) {
        $i = mod_inverse($a, $m);
        $ok = gcd($a, $m) === 1
            ? $i > 0 && $i < $m && (($a * $i) % $m + $m) % $m === 1
            : $i === null;
        check($ok, "inverse of $a mod $m");
    }
}

check(lcm(4, 6) === 12 && lcm(-4, 6) === 12 && lcm(0, 5) === 0, 'small lcm');
check(lcm(30000000000, 45000000000) === 90000000000, 'a * b does not fit');
check(throws(OverflowException::class, fn() => lcm(PHP_INT_MAX, PHP_INT_MAX - 1)), 'lcm does not fit');
check(gcd_all(84, 126, 210) === 42 && gcd_all(6, 10, 15) === 1, 'lists');
check(gcd_all() === 0 && gcd_all(0, -12, 18, 0) === 6, 'lists with zeros');

if (extension_loaded('gmp')) {
    check(gmp_cmp(gmp_gcd(1071, 462), gcd(1071, 462)) === 0, 'the GMP extension agrees');
}

ob_start();
main();
$out = (string) ob_get_clean();
$expected = str_replace("\r", '', (string) file_get_contents(__DIR__ . '/expected/euclid.txt'));
check($out === $expected, 'demo output');

if ($failures !== 0) {
    fwrite(STDERR, "$failures check(s) failed\n");
    exit(1);
}
echo "euclid: all tests passed\n";
