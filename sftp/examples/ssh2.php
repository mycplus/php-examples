<?php

// The same with the ssh2 extension
$config = require realpath($argv[1]);

$connection = ssh2_connect($config['host'], $config['port'])
    or exit("No connection\n");

$found = ssh2_fingerprint($connection, SSH2_FINGERPRINT_SHA1 | SSH2_FINGERPRINT_HEX);
if (!hash_equals($config['sha1_fingerprint'], strtolower($found))) {
    exit("Unknown server key $found\n");
}
ssh2_auth_pubkey_file($connection, $config['user'], "$config[key].pub", $config['key'])
    or exit("Login refused\n");

$sftp = ssh2_sftp($connection);
$folder = 'ssh2.sftp://' . intval($sftp) . ssh2_sftp_realpath($sftp, '.');

copy(__DIR__ . '/../composer.json', "$folder/composer.json.part");
ssh2_sftp_rename($sftp, 'composer.json.part', 'composer.json');
print_r(array_values(preg_grep('/^composer/', scandir($folder))));
echo strlen(file_get_contents("$folder/composer.json")), " bytes\n";
ssh2_sftp_unlink($sftp, 'composer.json');
