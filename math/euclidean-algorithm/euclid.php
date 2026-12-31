<?php
// euclid.php - greatest common divisor with the Euclidean algorithm, least
// common multiple, the extended algorithm and the modular inverse.
// Run: php euclid.php
declare(strict_types=1);

// Never negative, and gcd(0, 0) is 0. For PHP_INT_MIN abs() returns a float
// that is too large for an int, so the call below throws a TypeError.
function gcd(int $a, int $b): int
{
    return gcd_positive(abs($a), abs($b));
}

function gcd_positive(int $a, int $b): int
{
    while ($b !== 0) {
        [$a, $b] = [$b, $a % $b];
    }
    return $a;
}

// PHP turns a product that does not fit into a float, so check for that.
function lcm(int $a, int $b): int
{
    if ($a === 0 || $b === 0) {
        return 0;
    }
    $result = intdiv(abs($a), gcd($a, $b)) * abs($b);
    if (!is_int($result)) {
        throw new OverflowException("the LCM of $a and $b does not fit in an integer");
    }
    return $result;
}

function gcd_all(int ...$numbers): int
{
    return array_reduce($numbers, gcd(...), 0);     // gcd(0, n) is |n|
}

/**
 * Returns [g, x, y] with a * x + b * y == g, for a >= 0 and b >= 0.
 * @return array{int, int, int}
 */
function extended_gcd(int $a, int $b): array
{
    [$x, $next_x] = [1, 0];
    [$y, $next_y] = [0, 1];
    while ($b !== 0) {
        $q = intdiv($a, $b);
        [$a, $b] = [$b, $a - $q * $b];
        [$x, $next_x] = [$next_x, $x - $q * $next_x];
        [$y, $next_y] = [$next_y, $y - $q * $next_y];
    }
    return [$a, $x, $y];
}

// The number i in 1 .. m - 1 with a * i % m == 1, for m >= 2, or null.
function mod_inverse(int $a, int $m): ?int
{
    $a %= $m;
    [$g, $x] = extended_gcd($a < 0 ? $a + $m : $a, $m);
    if ($g !== 1) {
        return null;
    }
    return $x < 0 ? $x + $m : $x;
}

function print_steps(int $a, int $b): void
{
    while ($b !== 0) {
        echo $a, ' = ', intdiv($a, $b), ' * ', $b, ' + ', $a % $b, "\n";
        [$a, $b] = [$b, $a % $b];
    }
}

function main(): void
{
    print_steps(1071, 462);
    foreach ([[1071, 462], [48, -18], [0, 7], [0, 0]] as [$a, $b]) {
        echo "gcd($a, $b) = ", gcd($a, $b), "\n";
    }
    echo 'gcd(84, 126, 210) = ', gcd_all(84, 126, 210), "\n";
    echo 'lcm(100000, 75000) = ', lcm(100000, 75000), "\n";
    $g = gcd(1071, 462);
    echo '1071/462 = ', intdiv(1071, $g), '/', intdiv(462, $g), "\n";
    [$g, $x, $y] = extended_gcd(240, 46);
    echo "extended_gcd(240, 46): 240 * $x + 46 * $y = $g\n";
    echo 'mod_inverse(17, 3120) = ', mod_inverse(17, 3120), "\n";
    if (mod_inverse(6, 9) === null) {
        echo "mod_inverse(6, 9) = none\n";
    }
}

if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    main();
}
