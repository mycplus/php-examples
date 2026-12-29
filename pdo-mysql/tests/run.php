<?php

// Needs an empty database, see README.md. Deletes and creates the tables of schema.sql.
require __DIR__ . '/../src/connect.php';
require __DIR__ . '/../src/products.php';
require __DIR__ . '/../src/orders.php';
require __DIR__ . '/../src/structure.php';
error_reporting(E_ALL);
set_error_handler(function (int $level, string $message) {
    throw new ErrorException($message);
});

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo $ok ? 'ok    ' : 'FAIL  ', $name, "\n";
    $failed += $ok ? 0 : 1;
}

$db = connect();
echo 'PHP ', PHP_VERSION, ', ', $db->query('SELECT VERSION()')->fetchColumn(), "\n";
foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/../schema.sql') . "\n"))) as $sql) {
    $db->exec($sql);
}

// Types and characters
$row = $db->query('SELECT id, price, stock FROM products WHERE id = 1')->fetch();
check('numbers are int, decimals are text', $row === ['id' => 1, 'price' => '0.90', 'stock' => 500]);
check('emoji survives', $db->query('SELECT name FROM products WHERE id = 5')->fetchColumn() === 'Café mug ☕');

// CRUD
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../examples/crud.php'), $out, $code);
check('crud example', $code === 0 && array_slice($out, 1) === ['Eraser costs 1.20', '1 row changed', '1 row deleted', 'bool(false)']);

// Injection
$attack = "' OR '1'='1";
$unsafe = $db->query("SELECT COUNT(*) FROM products WHERE name = '$attack'")->fetchColumn();
$safe = $db->prepare('SELECT COUNT(*) FROM products WHERE name = ?');
$safe->execute([$attack]);
check('glued query returns all rows', $unsafe === 5);
check('prepared query returns none', $safe->fetchColumn() === 0);

// Search, sorting, pages
check('search', array_column(find_products($db, 'pen'), 'name') === ['Fountain pen', 'Pencil']);
check('percent sign is no wildcard', find_products($db, '%') === []);
check('unknown sorting falls back', find_products($db, '', 'id; DROP TABLE products') === find_products($db, ''));
check('pages', array_column(find_products($db, '', 'cheap', 2, 2), 'name') === ['Café mug ☕', 'Fountain pen']);
check('IN list', array_keys(products_by_id($db, [4, 1])) === [1, 4] && products_by_id($db, []) === []);

// Orders
$order = place_order($db, 'Ada', [1 => 10, 4 => 2]);
check('order: stock reduced', $db->query('SELECT stock FROM products WHERE id = 4')->fetchColumn() === 1);
check('order: two items', $db->query("SELECT COUNT(*) FROM order_items WHERE order_id = $order")->fetchColumn() === 2);
try {
    place_order($db, 'Bob', [1 => 1, 4 => 2]);
    check('order: refused', false);
} catch (RuntimeException $e) {
    check('order: refused', $e->getMessage() === 'Not enough stock for product 4');
}
check('order: nothing left behind', $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 1
    && $db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn() === 490);

// 20 customers want the last 3 lamps at the same time
$db->exec('UPDATE products SET stock = 3 WHERE id = 4');
$buyers = [];
for ($i = 0; $i < 20; $i++) {
    $buyers[] = proc_open([PHP_BINARY, __DIR__ . '/buyer.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
}
$sold = 0;
foreach ($buyers as $buyer) {
    $sold += proc_close($buyer) === 0 ? 1 : 0;
}
check('order: 3 lamps sold to 3 of 20 buyers', $sold === 3 && $db->query('SELECT stock FROM products WHERE id = 4')->fetchColumn() === 0);

// Duplicate
try {
    $db->prepare('INSERT INTO products (name, price) VALUES (?, ?)')->execute(['Pencil', '1.00']);
    check('duplicate', false);
} catch (PDOException $e) {
    check('duplicate has error code 1062', $e->getCode() === '23000' && $e->errorInfo[1] === 1062);
}

// Structure
$names = table_names($db);
sort($names);
check('tables', $names === ['order_items', 'orders', 'products']);
$columns = table_columns($db, 'products');
check('columns', array_column($columns, 'name') === ['id', 'name', 'price', 'stock', 'created_at'] && $columns[2]['type'] === 'decimal(10,2)');
$_GET = ['table' => 'products'];
ob_start();
require __DIR__ . '/../examples/table-viewer.php';
$html = ob_get_clean();
check('viewer', str_contains($html, '<td>varchar(100)</td>') && str_contains($html, 'gross price in euros'));

echo $failed ? "$failed failed\n" : "All tests passed\n";
exit($failed ? 1 : 0);
