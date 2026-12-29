<?php

use phpseclib4\Net\SFTP;

require $_SERVER['SFTP_AUTOLOAD'] ?? __DIR__ . '/../vendor/autoload.php';

$sftp = connect_sftp(require realpath($argv[1]));

$sftp->mkdir('reports');
$sftp->put('reports/hello.txt', "Hello from PHP\n");
$sftp->put('reports/composer.json', __DIR__ . '/../composer.json', SFTP::SOURCE_LOCAL_FILE);

foreach ($sftp->rawlist('reports') as $name => $file) {
    if ($file['type'] === 1) {
        printf("%-15s %5d bytes  %s\n", $name, $file['size'], date('Y-m-d', $file['mtime']));
    }
}

echo $sftp->get('reports/hello.txt');
$sftp->get('reports/hello.txt', sys_get_temp_dir() . '/hello.txt');

var_dump($sftp->file_exists('reports/hello.txt'));
$sftp->rename('reports/hello.txt', 'reports/greeting.txt');
$sftp->delete('reports/greeting.txt', false);
$sftp->delete('reports/composer.json', false);
$sftp->rmdir('reports');
