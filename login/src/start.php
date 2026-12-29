<?php

foreach (['config', 'passwords', 'session', 'tokens', 'limits', 'ip', 'accounts', 'remember', 'mail', 'html'] as $file) {
    require_once __DIR__ . "/$file.php";
}

$db = connect();
start_session();
$user = current_user($db);
if ($user === null) {
    log_in_from_cookie($db);
    $user = current_user($db);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_is_valid()) {
    http_response_code(403);
    page('Form expired', '<p>Please go back, reload the page and send the form again.</p>');
    exit;
}
