<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function open_queue(string $file): PDO
{
    $db = new PDO("sqlite:$file", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE IF NOT EXISTS mails (
        id INTEGER PRIMARY KEY, recipient TEXT NOT NULL, subject TEXT NOT NULL, body TEXT NOT NULL,
        attempts INTEGER NOT NULL DEFAULT 0, next_try INTEGER NOT NULL DEFAULT 0,
        sent_at INTEGER, last_error TEXT)');
    return $db;
}

function queue_mail(PDO $db, string $recipient, string $subject, string $body): void
{
    $db->prepare('INSERT INTO mails (recipient, subject, body) VALUES (?, ?, ?)')
        ->execute([$recipient, $subject, $body]);
}

function send_queue(PDO $db, PHPMailer $mail, int $limit = 50): array
{
    $result = ['sent' => 0, 'failed' => 0];
    $mail->SMTPKeepAlive = true;

    $due = $db->prepare('SELECT * FROM mails WHERE sent_at IS NULL AND attempts < 5 AND next_try <= ? ORDER BY id LIMIT ?');
    $due->bindValue(1, time(), PDO::PARAM_INT);
    $due->bindValue(2, $limit, PDO::PARAM_INT);
    $due->execute();

    foreach ($due->fetchAll(PDO::FETCH_ASSOC) as $row) {
        try {
            $mail->clearAddresses();
            $mail->addAddress($row['recipient']);
            $mail->Subject = $row['subject'];
            $mail->Body = $row['body'];
            $mail->send();
            $db->prepare('UPDATE mails SET sent_at = ?, last_error = NULL WHERE id = ?')->execute([time(), $row['id']]);
            $result['sent']++;
        } catch (Exception $e) {
            $wait = 60 * 5 ** $row['attempts'];
            $db->prepare('UPDATE mails SET attempts = attempts + 1, next_try = ?, last_error = ? WHERE id = ?')
                ->execute([time() + $wait, $e->getMessage(), $row['id']]);
            $mail->getSMTPInstance()->reset();
            $result['failed']++;
        }
    }
    $mail->smtpClose();
    return $result;
}
