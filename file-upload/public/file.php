<?php

require __DIR__ . '/../src/start.php';
session_write_close();

$statement = $db->prepare('SELECT * FROM files WHERE id = ? AND user_id = ?');
$statement->execute([(int) ($_GET['id'] ?? 0), current_user_id()]);
$file = $statement->fetch();
if (!$file) {
    http_response_code(404);
    exit('File not found');
}

$how = $file['type'] === 'image/webp' ? 'inline' : 'attachment';
$name = pathinfo($file['original_name'], PATHINFO_FILENAME) . '.' . pathinfo($file['stored_name'], PATHINFO_EXTENSION);
header("Content-Type: $file[type]");
header("Content-Length: $file[size]");
header("Content-Disposition: $how; filename*=UTF-8''" . rawurlencode($name));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
readfile(storage() . '/' . $file['stored_name']);
