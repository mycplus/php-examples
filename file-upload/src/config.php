<?php

const MAX_BYTES = 10 * 1024 * 1024;         // one file
const MAX_BYTES_PER_USER = 200 * 1024 * 1024;
const MAX_PIXELS = 50_000_000;              // width x height
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const OTHER_TYPES = ['application/pdf' => 'pdf'];

// This folder must be outside the web root.
function storage(): string
{
    return getenv('UPLOAD_FOLDER') ?: __DIR__ . '/../storage';
}

// Take the number from your login. Without a login, nobody should be able to upload.
function current_user_id(): int
{
    return (int) (getenv('EXAMPLE_USER') ?: 1);
}

function connect(): PDO
{
    $dsn = getenv('DB_DSN') ?: 'sqlite:' . storage() . '/files.sqlite';
    $db = new PDO($dsn, getenv('DB_USER') ?: null, getenv('DB_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (str_starts_with($dsn, 'sqlite:')) {
        $db->exec('CREATE TABLE IF NOT EXISTS files (
            id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL, stored_name TEXT NOT NULL UNIQUE,
            original_name TEXT NOT NULL, type TEXT NOT NULL, size INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    }
    return $db;
}
