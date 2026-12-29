<?php

require __DIR__ . '/../src/ip.php';

$blocked = file(__DIR__ . '/blocked-ips.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

if (ip_in_list(client_ip($_SERVER), $blocked)) {
    http_response_code(403);
    exit('Access denied');
}

echo 'Welcome';
