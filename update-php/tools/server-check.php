<?php
// Shows the PHP settings that matter before an update.
// In a browser the file deletes itself after the first request.

$needed = ['mbstring', 'curl', 'pdo_mysql', 'mysqli', 'gd', 'intl', 'zip', 'openssl'];
$securityEnds = ['8.3' => '2027-12-31', '8.4' => '2028-12-31', '8.5' => '2029-12-31', '8.6' => '2030-12-31'];

$branch = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
$ends = $securityEnds[$branch] ?? null;
if ($ends === null) {
    $support = 'not in the list, check php.net/supported-versions.php';
} elseif (date('Y-m-d') > $ends) {
    $support = "security fixes ended on $ends";
} else {
    $support = "security fixes until $ends";
}

$missing = array_filter($needed, function ($name) {
    return !extension_loaded($name);
});

$report = [
    'PHP version' => PHP_VERSION,
    'Support' => $support,
    'Runs as' => PHP_SAPI,
    'Settings file' => php_ini_loaded_file() ?: 'none',
    'System' => php_uname('s') . ' ' . php_uname('m'),
    'Missing extensions' => $missing ? implode(', ', $missing) : 'none',
    'memory_limit' => ini_get('memory_limit'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_execution_time' => ini_get('max_execution_time'),
    'display_errors' => ini_get('display_errors') ?: 'off',
    'error_log' => ini_get('error_log') ?: 'not set',
];

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
}
foreach ($report as $name => $value) {
    echo str_pad($name, 22), $value, "\n";
}
if (PHP_SAPI !== 'cli') {
    echo @unlink(__FILE__) ? "\nThis file has deleted itself.\n" : "\nDelete this file now.\n";
}
