<?php

function find_user(PDO $db, string $email): ?array
{
    $statement = $db->prepare('SELECT * FROM users WHERE email = ?');
    $statement->execute([strtolower($email)]);
    return $statement->fetch() ?: null;
}

// New account: only the address is saved. The password follows after the click in the mail.
function register(PDO $db, string $email): void
{
    try {
        $db->prepare('INSERT INTO users (email) VALUES (?)')->execute([strtolower($email)]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') {
            throw $e;
        }
    }
    send_password_link($db, $email);
}

function send_password_link(PDO $db, string $email): void
{
    $user = find_user($db, $email);
    if ($user === null || too_many($db, 'link ' . $user['id'], 3, 3600)) {
        return;
    }
    $token = create_token($db, $user['id'], 'password', 1800);
    send_mail($user['email'], 'Choose your password', 'This link works once, for 30 minutes: '
        . site() . '/password.php?token=' . $token);
}

function check_login(PDO $db, string $email, #[SensitiveParameter] string $password, string $ip): ?array
{
    $email = strtolower($email);
    $pair = "login $email " . ip_group($ip);
    $limits = [[$pair, 5], ["login $email", 100], ['login ' . ip_group($ip), 50]];
    foreach ($limits as [$name, $limit]) {
        if (too_many($db, $name, $limit, 900)) {
            return null;
        }
    }

    $user = find_user($db, $email);
    $hash = ($user['password_hash'] ?? '') ?: dummy_hash();
    if (!password_verify($password, $hash) || $user === null || $user['password_hash'] === '') {
        return null;
    }

    forget_attempts($db, $pair);
    if (password_needs_rehash($hash, password_algorithm())) {
        $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, password_algorithm()), $user['id']]);
    }
    return $user;
}

// Hash of a random password, so that a login without an account takes just as long.
function dummy_hash(): string
{
    return defined('PASSWORD_ARGON2ID')
        ? '$argon2id$v=19$m=65536,t=4,p=1$dzdFaFhjRTZYTVRiRkoxWA$M3gjWzSz4/6Gr+k3gEZV9QVWveV2lFig9kJXFeqjlqo'
        : '$2y$12$UQol9pHWrFZQC3V7ODpLZeTg4jqWnj1HbZSKUF8/bopavqqV.xPL2';
}

function set_password(PDO $db, int $userId, #[SensitiveParameter] string $password): void
{
    $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($password, password_algorithm()), $userId]);
    log_out_everywhere($db, $userId);
}

function log_out_everywhere(PDO $db, int $userId): void
{
    $db->prepare('UPDATE users SET auth_version = auth_version + 1 WHERE id = ?')->execute([$userId]);
    $db->prepare('DELETE FROM tokens WHERE user_id = ?')->execute([$userId]);
}
