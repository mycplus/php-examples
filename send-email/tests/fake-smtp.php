<?php

// A tiny SMTP server for one connection. Accepts only the expected XOAUTH2 login.
$server = stream_socket_server('tcp://127.0.0.1:' . $argv[1]);
$expected = $argv[2];
$client = stream_socket_accept($server, 15);
$data = false;
fwrite($client, "220 fake\r\n");
while (($line = fgets($client)) !== false) {
    $line = rtrim($line);
    if ($data) {
        if ($line === '.') {
            $data = false;
            fwrite($client, "250 2.0.0 OK\r\n");
        }
        continue;
    }
    $answer = match (true) {
        str_starts_with($line, 'EHLO') => "250-fake\r\n250 AUTH XOAUTH2",
        str_starts_with($line, 'AUTH') => $line === "AUTH XOAUTH2 $expected"
            ? '235 2.7.0 Authentication successful' : '535 5.7.3 Authentication unsuccessful',
        $line === 'DATA' => '354 go',
        $line === 'QUIT' => '221 bye',
        default => '250 OK',
    };
    $data = $line === 'DATA';
    fwrite($client, "$answer\r\n");
}
