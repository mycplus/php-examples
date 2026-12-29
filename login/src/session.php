<?php

function start_session(): void
{
    session_name('login');
    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => uses_https(),
    ]);
}

function log_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => $user['id'],
        'auth_version' => $user['auth_version'],
        'started' => time(),
        'last_seen' => time(),
    ];
}

function current_user(PDO $db): ?array
{
    $idle = time() - ($_SESSION['last_seen'] ?? 0) > 3600;
    $old = time() - ($_SESSION['started'] ?? 0) > 12 * 3600;
    if (!isset($_SESSION['user_id']) || $idle || $old) {
        return null;
    }

    $statement = $db->prepare('SELECT id, email, auth_version FROM users WHERE id = ?');
    $statement->execute([$_SESSION['user_id']]);
    $user = $statement->fetch();
    if (!$user || $user['auth_version'] !== $_SESSION['auth_version']) {
        return null;
    }
    $_SESSION['last_seen'] = time();
    return $user;
}

function log_out(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_is_valid(): bool
{
    $sent = $_POST['csrf'] ?? null;
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}
