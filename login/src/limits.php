<?php

// Counts this attempt and answers whether there were too many.
function too_many(PDO $db, string $name, int $limit, int $seconds): bool
{
    $key = hash('sha256', $name);
    $db->prepare('INSERT INTO attempts (name, created_at) VALUES (?, ?)')->execute([$key, time()]);
    $count = $db->prepare('SELECT COUNT(*) FROM attempts WHERE name = ? AND created_at > ?');
    $count->execute([$key, time() - $seconds]);
    return $count->fetchColumn() > $limit;
}

function forget_attempts(PDO $db, string $name): void
{
    $db->prepare('DELETE FROM attempts WHERE name = ?')->execute([hash('sha256', $name)]);
}
