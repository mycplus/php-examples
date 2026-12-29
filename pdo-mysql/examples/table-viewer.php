<?php

// Shows the structure of the tables. Protect this page with a login.
require_once __DIR__ . '/../src/connect.php';
require_once __DIR__ . '/../src/structure.php';

$db = connect();
$h = fn(?string $value): string => htmlspecialchars($value ?? '');
$tables = table_names($db);
$table = in_array($_GET['table'] ?? null, $tables, true) ? $_GET['table'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Tables</title></head>
<body>
<ul>
    <?php foreach ($tables as $name): ?>
        <li><a href="?table=<?= rawurlencode($name) ?>"><?= $h($name) ?></a></li>
    <?php endforeach ?>
</ul>
<?php if ($table !== null): ?>
    <h1><?= $h($table) ?></h1>
    <table>
        <tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th><th>Comment</th></tr>
        <?php foreach (table_columns($db, $table) as $column): ?>
            <tr><?php foreach ($column as $value): ?><td><?= $h($value) ?></td><?php endforeach ?></tr>
        <?php endforeach ?>
    </table>
<?php endif ?>
</body>
</html>
