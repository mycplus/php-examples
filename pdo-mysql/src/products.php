<?php

function find_products(PDO $db, string $search, string $sort = 'name', int $page = 1, int $perPage = 20): array
{
    $columns = ['name' => 'name ASC', 'cheap' => 'price ASC', 'new' => 'created_at DESC'];
    $order = $columns[$sort] ?? $columns['name'];
    $offset = (max(1, $page) - 1) * $perPage;

    $statement = $db->prepare(
        "SELECT id, name, price, stock FROM products
         WHERE name LIKE ? ORDER BY $order, id LIMIT ? OFFSET ?"
    );
    $statement->execute(['%' . addcslashes($search, '%_\\') . '%', $perPage, $offset]);
    return $statement->fetchAll();
}

function products_by_id(PDO $db, array $ids): array
{
    if (!$ids) {
        return [];
    }
    $marks = implode(', ', array_fill(0, count($ids), '?'));
    $statement = $db->prepare("SELECT id, name, price FROM products WHERE id IN ($marks)");
    $statement->execute(array_values($ids));
    return $statement->fetchAll(PDO::FETCH_UNIQUE);
}
