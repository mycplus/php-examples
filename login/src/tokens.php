<?php

function create_token(PDO $db, int $userId, string $purpose, int $seconds): string
{
    $token = bin2hex(random_bytes(32));
    $db->prepare('INSERT INTO tokens (hash, user_id, purpose, expires_at) VALUES (?, ?, ?, ?)')
        ->execute([hash('sha256', $token), $userId, $purpose, time() + $seconds]);
    return $token;
}

function find_token(PDO $db, string $token, string $purpose): ?array
{
    $statement = $db->prepare(
        'SELECT users.* FROM tokens JOIN users ON users.id = tokens.user_id
         WHERE tokens.hash = ? AND tokens.purpose = ? AND tokens.expires_at > ?'
    );
    $statement->execute([hash('sha256', $token), $purpose, time()]);
    return $statement->fetch() ?: null;
}

// True for one caller only, also when two requests arrive at the same moment.
function delete_token(PDO $db, string $token): bool
{
    $statement = $db->prepare('DELETE FROM tokens WHERE hash = ?');
    $statement->execute([hash('sha256', $token)]);
    return $statement->rowCount() === 1;
}
