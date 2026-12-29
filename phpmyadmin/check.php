<?php

// Finds out why phpMyAdmin cannot reach the database.
// Usage: php check.php [user] [port] [address of phpMyAdmin]

$user = $argv[1] ?? 'root';
$port = (int) ($argv[2] ?? 3306);
$page = $argv[3] ?? 'http://localhost/phpmyadmin/';

function result(string $what, string $found, string $hint = ''): void
{
    echo str_pad($what, 12), $found, "\n", $hint === '' ? '' : str_repeat(' ', 12) . "-> $hint\n";
}

$context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
$stream = @fopen($page, 'r', false, $context);
$html = $stream === false ? '' : (string) stream_get_contents($stream);
$headers = $stream === false ? [] : (stream_get_meta_data($stream)['wrapper_data'] ?? []);
$status = preg_match('~^HTTP/\S+ (\d+)~', $headers[0] ?? '', $match) ? (int) $match[1] : 0;
if ($status === 0) {
    result('Web server', 'no answer', 'Start Apache or check the port in the address.');
} elseif ($status === 404) {
    result('Web server', 'runs, but this address does not exist', 'phpMyAdmin is not installed here or has another name.');
} elseif ($status === 403) {
    result('Web server', 'refuses access', 'Check the "Require" lines in the Apache configuration of phpMyAdmin.');
} elseif (str_contains($html, '<?php')) {
    result('Web server', 'shows PHP code', 'PHP is not active in the web server.');
} else {
    result('Web server', "answers with status $status");
}

$socket = @fsockopen('127.0.0.1', $port, $code, $message, 3);
if ($socket === false) {
    result('Database', "nothing listens on port $port", 'Start MySQL or MariaDB, or find its port in my.ini or my.cnf.');
    exit(1);
}
fclose($socket);
result('Database', "listens on port $port");

if (!extension_loaded('mysqli')) {
    result('PHP', 'the mysqli extension is missing', 'Enable extension=mysqli in php.ini.');
    exit(1);
}

echo "Password for $user (it is visible, empty for none): ";
$password = rtrim((string) fgets(STDIN), "\r\n");
mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli('127.0.0.1', $user, $password, '', $port);
$hints = [
    1045 => 'The password is wrong. Correct it in config.inc.php or reset it.',
    1698 => 'This user logs in through the system (sudo). Create another user for phpMyAdmin.',
];
if ($db->connect_errno) {
    result('Login', "error $db->connect_errno: $db->connect_error", $hints[$db->connect_errno] ?? '');
    exit(1);
}
result('Login', "works, server version $db->server_info");
