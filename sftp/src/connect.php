<?php

use phpseclib4\Crypt\PublicKeyLoader;
use phpseclib4\Net\SFTP;

class LoginRefused extends RuntimeException
{
}

class WrongServer extends RuntimeException
{
}

function connect_sftp(array $config): SFTP
{
    $sftp = new SFTP($config['host'], $config['port'] ?? 22, 10);

    // Check the server first. After login() it would already know the password.
    $found = fingerprint($sftp);
    if (!hash_equals($config['fingerprint'], $found)) {
        throw new WrongServer("Unknown server key $found");
    }

    $secret = isset($config['key'])
        ? PublicKeyLoader::loadPrivateKey(file_get_contents($config['key']), $config['passphrase'] ?? false)
        : $config['password'];
    if (!$sftp->login($config['user'], $secret)) {
        throw new LoginRefused("The server refused the login of $config[user]");
    }
    return $sftp;
}

// Same format as ssh-keygen -l shows
function fingerprint(SFTP $sftp): string
{
    $key = $sftp->getServerPublicHostKey() ?? throw new WrongServer('The server could not prove its key');
    $blob = base64_decode(explode(' ', $key)[1]);
    return 'SHA256:' . rtrim(base64_encode(hash('sha256', $blob, true)), '=');
}
