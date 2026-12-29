<?php

require __DIR__ . '/../src/connect.php';
require __DIR__ . '/../src/orders.php';

try {
    place_order(connect(), 'Buyer', [4 => 1]);
} catch (RuntimeException) {
    exit(1);
}
