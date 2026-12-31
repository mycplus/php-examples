<?php

require __DIR__ . '/../src/load.php';
require __DIR__ . '/../src/feed.php';

$feed = load_xml(__DIR__ . '/../data/feed.xml');

foreach ($feed->channel->item as $item) {
    $product = product($item);
    printf("%s  %s  %.2f %s  %d images\n", $product['id'], $product['title'], $product['cents'] / 100, $product['currency'], count($product['images']));
}
