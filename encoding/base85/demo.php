<?php
declare(strict_types=1);

require __DIR__ . '/base85.php';

function attempt(string $text): string
{
    try {
        return base85_decode($text);
    } catch (InvalidArgumentException) {
        return 'not valid';
    }
}

$variants = array_keys(BASE85_ALPHABETS);
foreach ($variants as $variant) {
    printf("%-8s %s\n", $variant, base85_encode('Base85 is small.', $variant));
}

echo "\nOne group, the word Base:\n";
$number = unpack('N', 'Base')[1];
$digits = array_map(fn(int $power): int => intdiv($number, 85 ** $power) % 85, [4, 3, 2, 1, 0]);
printf("number   %d\ndigits   %s\nascii85  %s\n", $number, implode(' ', $digits), base85_encode('Base'));

echo "\nShort groups:\n";
foreach (['B', 'Ba', 'Bas', 'Base'] as $part) {
    printf("%-8s %s\n", $part, base85_encode($part));
}

echo "\nFour zero bytes:\n";
foreach ($variants as $variant) {
    printf("%-8s %s\n", $variant, base85_encode("\0\0\0\0", $variant));
}

echo "\nBack again:\n", attempt("<~6=FqH3&Mg\nmF!,O@@;Ka4~>"), "\n";
foreach (['6=Fq', '6=Fqv', 's8W-"', '6=FqH3'] as $wrong) {
    printf("%-8s %s\n", $wrong, attempt($wrong));
}
