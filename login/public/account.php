<?php

require __DIR__ . '/../src/start.php';

if ($user === null) {
    redirect('login.php');
}

page('Your account', '<p>Logged in as ' . h($user['email']) . '</p>'
    . form('', 'Log out', 'logout.php')
    . form('<input type="hidden" name="everywhere" value="1">', 'Log out on all devices', 'logout.php'));
