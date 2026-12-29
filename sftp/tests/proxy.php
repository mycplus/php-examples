<?php

// Forwards port 2223 to the test server and cuts the first connection after 300 KB.
[, $from, $to] = $argv;
$listener = stream_socket_server("tcp://127.0.0.1:$from");
for ($number = 1; $client = stream_socket_accept($listener, -1); $number++) {
    $server = stream_socket_client("tcp://127.0.0.1:$to");
    $bytes = 0;
    while (true) {
        $read = [$client, $server];
        $none = null;
        stream_select($read, $none, $none, null);
        foreach ($read as $side) {
            $data = fread($side, 65536);
            if ($data === '' || $data === false) {
                break 2;
            }
            fwrite($side === $client ? $server : $client, $data);
            $bytes += strlen($data);
        }
        if ($number === 1 && $bytes > 300_000) {
            break;
        }
    }
    fclose($client);
    fclose($server);
}
