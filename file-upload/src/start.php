<?php

foreach (['config', 'upload', 'image'] as $file) {
    require_once __DIR__ . "/$file.php";
}

session_start(['use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if (!is_dir(storage())) {
    mkdir(storage(), 0750, true);
}
$db = connect();

function h(string $text): string
{
    return htmlspecialchars($text);
}
