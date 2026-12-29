<?php

require __DIR__ . '/../src/start.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(input('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error = 'Please enter a valid email address.';
    } elseif (too_many($db, 'mail ' . ip_group(client_ip($_SERVER)), 20, 3600)) {
        $error = 'Too many requests. Please try again later.';
    } else {
        register($db, $email);
        page('Check your mailbox', '<p>We have sent you a link to choose your password.</p>');
        exit;
    }
}
page('Register', form(email_field(), 'Register'), $error);
