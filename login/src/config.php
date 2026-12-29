<?php

// Fixed address of the site. Never build links in mails from the Host header.
function site(): string
{
    return getenv('SITE_URL') ?: 'http://localhost:8000';
}

function uses_https(): bool
{
    return str_starts_with(site(), 'https://');
}

function connect(): PDO
{
    $dsn = getenv('DB_DSN') ?: 'sqlite:' . sys_get_temp_dir() . '/login-example.sqlite';
    $db = new PDO($dsn, getenv('DB_USER') ?: null, getenv('DB_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (str_starts_with($dsn, 'sqlite:')) {
        $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
        if (!$db->query("SELECT 1 FROM sqlite_master WHERE name = 'users'")->fetch()) {
            $db->exec(file_get_contents(__DIR__ . '/../schema-sqlite.sql'));
        }
    }
    return $db;
}
