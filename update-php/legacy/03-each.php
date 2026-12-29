<?php
$prices = ['pen' => 2, 'book' => 12];
while (list($name, $price) = each($prices)) {
    echo "$name $price\n";
}
