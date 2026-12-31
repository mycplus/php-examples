<?php

require __DIR__ . '/../src/load.php';

$order = load_xml(__DIR__ . '/../data/order.xml');

$order->customer->name = 'Khalil & Sons';
$order->item[0]['quantity'] = '3';
unset($order->item[1]);

$new = $order->addChild('item');
$new['sku'] = 'M-300';
$new['quantity'] = '1';
$new->name = 'Mint tea';
$new->price = '3.20';
$new->price['currency'] = 'EUR';

$order->asXML(sys_get_temp_dir() . '/order-new.xml');
echo file_get_contents(sys_get_temp_dir() . '/order-new.xml');
