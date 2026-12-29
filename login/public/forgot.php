<?php

require __DIR__ . '/../src/start.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (too_many($db, 'mail ' . ip_group(client_ip($_SERVER)), 20, 3600)) {
        $error = 'Too many requests. Please try again later.';
    } else {
        send_password_link($db, trim(input('email')));
        page('Check your mailbox', '<p>If there is an account with this address, we have sent a link.</p>');
        exit;
    }
}
page('Forgot your password?', form(email_field(), 'Send link'), $error);
