<?php
$quantity = 'three';
if (!is_numeric($quantity)) {
    echo "Please enter a number\n";
    exit;
}
echo $quantity * 5, "\n";
