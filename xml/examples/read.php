<?php

require __DIR__ . '/../src/load.php';

$order = load_xml(__DIR__ . '/../data/order.xml');

echo 'Order ', $order['number'], ' for ', $order->customer->name, PHP_EOL;
echo 'Send to: ', $order->customer->{'delivery-address'}, PHP_EOL;

$cents = 0;
foreach ($order->item as $item) {
    echo $item['quantity'], ' x ', $item->name, ', ', $item->price, ' ', $item->price['currency'], PHP_EOL;
    $cents += (int) $item['quantity'] * (int) round((float) $item->price * 100);
}
printf("Total: %.2f\n", $cents / 100);
