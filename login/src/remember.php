<?php

const REMEMBER_SECONDS = 30 * 86400;

function remember(PDO $db, int $userId): void
{
    set_remember_cookie(create_token($db, $userId, 'remember', REMEMBER_SECONDS), time() + REMEMBER_SECONDS);
}

function log_in_from_cookie(PDO $db): void
{
    $token = $_COOKIE['remember'] ?? '';
    $user = is_string($token) && $token !== '' ? find_token($db, $token, 'remember') : null;
    if ($user !== null) {
        log_in($user);
    }
}

function forget_me(PDO $db): void
{
    if (is_string($_COOKIE['remember'] ?? null)) {
        delete_token($db, $_COOKIE['remember']);
        set_remember_cookie('', 1);
    }
}

function set_remember_cookie(string $value, int $expires): void
{
    setcookie('remember', $value, [
        'expires' => $expires,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => uses_https(),
    ]);
}
