<?php

require __DIR__ . '/../src/start.php';

header('Referrer-Policy: no-referrer');
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$owner = find_token($db, $token, 'password');
if ($owner === null) {
    http_response_code(410);
    page('Link not valid', '<p>The link was used before or is too old. <a href="forgot.php">Get a new link</a></p>');
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = password_problem(input('password'), $owner['email']);
    if ($error === null && delete_token($db, $token)) {
        set_password($db, $owner['id'], input('password'));
        redirect('login.php');
    }
}
$field = '<p><label>New password <input type="password" name="password" autocomplete="new-password" minlength="15" required></label></p>';
page('Choose your password', form($field, 'Save'), $error);
