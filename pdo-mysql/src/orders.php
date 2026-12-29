<?php

// $items: product number => quantity
function place_order(PDO $db, string $customer, array $items): int
{
    $db->beginTransaction();
    try {
        $db->prepare('INSERT INTO orders (customer) VALUES (?)')->execute([$customer]);
        $orderId = (int) $db->lastInsertId();

        $take = $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
        $add = $db->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, price)
             SELECT ?, id, ?, price FROM products WHERE id = ?'
        );

        ksort($items);
        foreach ($items as $productId => $quantity) {
            $take->execute([$quantity, $productId, $quantity]);
            if ($take->rowCount() !== 1) {
                throw new RuntimeException("Not enough stock for product $productId");
            }
            $add->execute([$orderId, $quantity, $productId]);
        }
        $db->commit();
        return $orderId;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
