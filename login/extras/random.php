<?php

echo 'A dice roll:      ', random_int(1, 6), PHP_EOL;
echo 'A 6-digit code:   ', sprintf('%06d', random_int(0, 999999)), PHP_EOL;
echo 'A token:          ', bin2hex(random_bytes(16)), PHP_EOL;

$random = new Random\Randomizer();
echo 'A coupon code:    ', $random->getBytesFromString('ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 10), PHP_EOL;
echo 'Lottery numbers:  ', implode(', ', $random->pickArrayKeys(array_fill(1, 49, null), 6)), PHP_EOL;
echo 'A random float:   ', $random->getFloat(0, 1), PHP_EOL;

mt_srand(42);
$first = [mt_rand(1, 100), mt_rand(1, 100), mt_rand(1, 100)];
mt_srand(42);
$second = [mt_rand(1, 100), mt_rand(1, 100), mt_rand(1, 100)];
echo 'mt_rand, seed 42: ', implode(' ', $first), ' and again ', implode(' ', $second), PHP_EOL;
