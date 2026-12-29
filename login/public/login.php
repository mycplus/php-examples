<?php

require __DIR__ . '/../src/start.php';

if ($user !== null) {
    redirect('account.php');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $found = check_login($db, trim(input('email')), input('password'), client_ip($_SERVER));
    if ($found !== null) {
        log_in($found);
        if (input('remember') === '1') {
            remember($db, $found['id']);
        }
        redirect('account.php');
    }
    $error = 'That did not work. Check your email and password. After several wrong attempts, wait 15 minutes or set a new password.';
}

$fields = email_field() . '
<p><label>Password <input type="password" name="password" autocomplete="current-password" required></label></p>
<p><label><input type="checkbox" name="remember" value="1"> Stay logged in on this device</label></p>';
page('Log in', form($fields, 'Log in') . '<p><a href="forgot.php">Forgot your password?</a></p>', $error);
