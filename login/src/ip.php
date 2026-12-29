<?php

function ip_in_range(string $ip, string $range): bool
{
    [$network, $bits] = explode('/', $range, 2) + [1 => null];
    $ip = @inet_pton($ip);
    $network = @inet_pton($network);
    if ($ip === false || $network === false || strlen($ip) !== strlen($network)) {
        return false;
    }
    $all = strlen($ip) * 8;
    $bits = $bits === null ? $all : (int) $bits;
    if ($bits < 0 || $bits > $all) {
        return false;
    }
    $bytes = intdiv($bits, 8);
    if (substr($ip, 0, $bytes) !== substr($network, 0, $bytes)) {
        return false;
    }
    $rest = $bits % 8;
    if ($rest === 0) {
        return true;
    }
    $mask = 0xFF << (8 - $rest) & 0xFF;
    return (ord($ip[$bytes]) & $mask) === (ord($network[$bytes]) & $mask);
}

function ip_in_list(string $ip, array $ranges): bool
{
    foreach ($ranges as $range) {
        if (ip_in_range($ip, $range)) {
            return true;
        }
    }
    return false;
}

// Believes the header only when the request really comes from our proxy.
function client_ip(array $server, array $proxies = [], string $header = 'HTTP_CF_CONNECTING_IP'): string
{
    $ip = $server['REMOTE_ADDR'];
    $sent = $server[$header] ?? '';
    if (ip_in_list($ip, $proxies) && filter_var($sent, FILTER_VALIDATE_IP)) {
        return $sent;
    }
    return $ip;
}

// One home or office usually gets a whole /64 of IPv6 addresses, so count them as one.
function ip_group(string $ip): string
{
    $packed = inet_pton($ip);
    return strlen($packed) === 16 ? inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64' : $ip;
}
