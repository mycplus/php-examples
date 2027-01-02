<?php
// Base85 in three variants: Ascii85, Z85 and the alphabet of Git.
declare(strict_types=1);

const BASE85_ALPHABETS = [
    'ascii85' => '!"#$%&\'()*+,-./0123456789:;<=>?@ABCDEFGHIJKLMNOPQRSTUVWXYZ[\\]^_`abcdefghijklmnopqrstu',
    'z85' => '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ.-:+=^!/*?&<>()[]{}@%$#',
    'git' => '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz!#$%&()*+-;<=>?@^_`{|}~',
];

function base85_encode(string $data, string $variant = 'ascii85'): string
{
    $alphabet = BASE85_ALPHABETS[$variant];
    if ($variant === 'z85' && strlen($data) % 4 !== 0) {
        throw new InvalidArgumentException('Z85 needs a multiple of 4 bytes');
    }
    $text = '';
    foreach ($data === '' ? [] : str_split($data, 4) as $group) {
        $number = unpack('N', str_pad($group, 4, "\0"))[1];
        if ($variant === 'ascii85' && $group === "\0\0\0\0") {
            $text .= 'z';
            continue;
        }
        $digits = '';
        for ($i = 0; $i < 5; $i++) {
            $digits = $alphabet[$number % 85] . $digits;
            $number = intdiv($number, 85);
        }
        $text .= substr($digits, 0, strlen($group) + 1);
    }
    return $text;
}

function base85_decode(string $text, string $variant = 'ascii85'): string
{
    $alphabet = BASE85_ALPHABETS[$variant];
    if ($variant === 'ascii85') {
        $text = preg_replace(['/\s/', '/^<~/', '/~>$/'], '', $text);
    } elseif ($variant === 'z85' && strlen($text) % 5 !== 0) {
        throw new InvalidArgumentException('Z85 needs a multiple of 5 characters');
    }

    $data = '';
    $number = 0;
    $count = 0;
    for ($i = 0; $i < strlen($text); $i++) {
        if ($text[$i] === 'z' && $variant === 'ascii85' && $count === 0) {
            $data .= "\0\0\0\0";
            continue;
        }
        $value = strpos($alphabet, $text[$i]);
        if ($value === false) {
            throw new InvalidArgumentException("unexpected character $text[$i]");
        }
        $number = $number * 85 + $value;
        if (++$count === 5) {
            $data .= base85_group($number);
            $number = 0;
            $count = 0;
        }
    }
    if ($count === 1) {
        throw new InvalidArgumentException('one character is left over');
    }
    if ($count > 1) {
        for ($i = $count; $i < 5; $i++) {
            $number = $number * 85 + 84;
        }
        $data .= substr(base85_group($number), 0, $count - 1);
    }
    return $data;
}

function base85_group(int $number): string
{
    if ($number > 0xFFFFFFFF) {
        throw new InvalidArgumentException('a group is too large');
    }
    return pack('N', $number);
}
