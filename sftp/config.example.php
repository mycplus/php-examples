<?php

// Copy this file to config.php and keep it outside the web root.
return [
    'host' => 'sftp.example.com',
    'port' => 22,
    'user' => 'shop',
    'key' => '/home/shop/.ssh/partner_ed25519',
    'passphrase' => getenv('SFTP_PASSPHRASE') ?: false,
    // 'password' => getenv('SFTP_PASSWORD'),   // in place of the key
    'fingerprint' => 'SHA256:put the fingerprint from your partner here',

    'download' => ['from' => 'outgoing', 'to' => '/var/data/partner/in'],
    'upload' => ['from' => '/var/data/partner/out', 'to' => 'incoming'],
];
