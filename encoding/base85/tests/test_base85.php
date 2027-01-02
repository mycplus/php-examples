<?php
// Dependency-free tests: php tests/test_base85.php
declare(strict_types=1);

require __DIR__ . '/../base85.php';

$failures = 0;
function check(bool $ok, string $what): void
{
    global $failures;
    if (!$ok) {
        fwrite(STDERR, "CHECK failed: $what\n");
        $failures++;
    }
}

function refused(callable $call): bool
{
    try {
        $call();
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

function check_pair(string $data, string $text, string $variant): void
{
    check(base85_encode($data, $variant) === $text, "encode $text");
    check(base85_decode($text, $variant) === $data, "decode $text");
}

check(PHP_INT_SIZE === 8, 'needs 64-bit integers');

$lines = file(__DIR__ . '/vectors.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    [$hex, $ascii85, $git, $z85] = explode(' ', rtrim($line));
    $data = hex2bin($hex);
    check_pair($data, $ascii85, 'ascii85');
    check_pair($data, $git, 'git');
    if (strlen($data) % 4 === 0) {
        check_pair($data, $z85, 'z85');
    }
}
check(count($lines) === 400, '400 samples');

check_pair(hex2bin('864fd26fb559f75b'), 'HelloWorld', 'z85');
check_pair('', '', 'ascii85');
check(base85_decode(" <~ z ~> \n") === "\0\0\0\0", 'wrapper and spaces');
check(base85_decode('s8W-!') === "\xff\xff\xff\xff", 'largest group');
foreach (['6', '6=FqH3', '6=Fqv', '6=z', '6=Fq~>x', 's8W-"'] as $text) {
    check(refused(fn() => base85_decode($text)), "refuse $text");
}
check(refused(fn() => base85_decode("00000\n", 'git')), 'a line break in the Git variant');
check(refused(fn() => base85_decode('0000', 'z85')) && refused(fn() => base85_decode('0000"', 'z85')), 'Z85');
check(refused(fn() => base85_encode('abc', 'z85')), 'Z85 length');

if ($failures > 0) {
    exit(1);
}
echo "all tests passed\n";
