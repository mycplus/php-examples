<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/mailer.php';
require __DIR__ . '/../src/queue.php';

$lock = fopen(sys_get_temp_dir() . '/send-queue.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit("Already running\n");
}

$db = open_queue(setting('MAIL_QUEUE', __DIR__ . '/../mails.sqlite'));
$result = send_queue($db, create_mailer());
echo "{$result['sent']} sent, {$result['failed']} failed\n";
