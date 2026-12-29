<?php

require __DIR__ . '/../src/connect.php';
$db = connect();

$insert = $db->prepare('INSERT INTO products (name, price, stock) VALUES (:name, :price, :stock)');
$insert->execute(['name' => 'Eraser', 'price' => '1.20', 'stock' => 200]);
$id = $db->lastInsertId();
echo "New product: $id\n";

$select = $db->prepare('SELECT * FROM products WHERE id = ?');
$select->execute([$id]);
$product = $select->fetch();
echo $product['name'], ' costs ', $product['price'], "\n";

$update = $db->prepare('UPDATE products SET price = ? WHERE id = ?');
$update->execute(['1.40', $id]);
echo $update->rowCount(), " row changed\n";

$delete = $db->prepare('DELETE FROM products WHERE id = ?');
$delete->execute([$id]);
echo $delete->rowCount(), " row deleted\n";

$select->execute([$id]);
var_dump($select->fetch());
