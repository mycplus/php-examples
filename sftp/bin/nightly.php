<?php

// Usage: php bin/nightly.php config.php
require $_SERVER['SFTP_AUTOLOAD'] ?? __DIR__ . '/../vendor/autoload.php';

$config = require realpath($argv[1] ?? __DIR__ . '/../config.php');

$lock = fopen(sys_get_temp_dir() . '/sftp-nightly-' . md5($config['host'] . $config['user']) . '.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit("The last run is still working.\n");
}

try {
    with_retry(function () use ($config) {
        $sftp = connect_sftp($config);

        ['from' => $from, 'to' => $to] = $config['download'];
        foreach (finished_files($sftp, $from, $config['minimum_age'] ?? 60) as $name) {
            download_file($sftp, "$from/$name", "$to/$name");
            $sftp->delete("$from/$name", false);
            echo date('H:i:s'), " downloaded $name\n";
        }

        ['from' => $from, 'to' => $to] = $config['upload'];
        foreach (glob("$from/*") as $file) {
            if (is_file($file) && !str_ends_with($file, '.part')) {
                upload_file($sftp, $file, "$to/" . basename($file));
                rename($file, "$from/sent/" . basename($file));
                echo date('H:i:s'), ' uploaded ', basename($file), "\n";
            }
        }
    }, pause: $config['pause'] ?? 30);
} catch (Throwable $problem) {
    fwrite(STDERR, 'SFTP transfer failed: ' . $problem::class . ': ' . $problem->getMessage() . "\n");
    exit(1);
}
