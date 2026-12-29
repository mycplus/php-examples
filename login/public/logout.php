<?php

require __DIR__ . '/../src/start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user !== null && input('everywhere') === '1') {
        log_out_everywhere($db, $user['id']);
    }
    forget_me($db);
    log_out();
}
redirect('login.php');
