<?php

// Run once a day with cron.
require __DIR__ . '/../src/config.php';

$db = connect();
$tokens = $db->prepare('DELETE FROM tokens WHERE expires_at < ?');
$tokens->execute([time()]);
$attempts = $db->prepare('DELETE FROM attempts WHERE created_at < ?');
$attempts->execute([time() - 86400]);
echo $tokens->rowCount(), ' tokens and ', $attempts->rowCount(), ' attempts deleted', PHP_EOL;
