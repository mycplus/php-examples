<?php

// Needs PHP 8.4 or newer
use Dom\XMLDocument;

$order = XMLDocument::createFromFile(__DIR__ . '/../data/order.xml');

echo $order->querySelector('item[sku="C-200"] > name')->textContent, PHP_EOL;

foreach ($order->querySelectorAll('item') as $item) {
    if ((int) $item->getAttribute('quantity') < 2) {
        $item->remove();
    }
}
echo $order->querySelectorAll('item')->length, " item left\n";
