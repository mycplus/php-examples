<?php

function check_spf(array $texts): string
{
    $spf = array_values(array_filter($texts, fn($t) => preg_match('/^v=spf1(\s|$)/i', $t)));
    return match (true) {
        !$spf => 'missing',
        count($spf) > 1 => 'error: ' . count($spf) . ' SPF records, only one is allowed',
        (bool) preg_match('/\+all\b/i', $spf[0]) => 'dangerous: +all allows every server',
        default => "found: $spf[0]",
    };
}

function check_dkim(array $texts): string
{
    foreach ($texts as $text) {
        if (preg_match('/\bp=([^;\s]*)/i', $text, $match)) {
            return $match[1] === '' ? 'key has been withdrawn' : 'found';
        }
    }
    return 'missing';
}

function check_dmarc(array $texts): string
{
    foreach ($texts as $text) {
        if (preg_match('/^v=DMARC1\s*;/i', $text) && preg_match('/\bp=(none|quarantine|reject)/i', $text, $match)) {
            return 'found: policy ' . strtolower($match[1]);
        }
    }
    return 'missing';
}

function txt_records(string $name): array
{
    return array_column(@dns_get_record($name, DNS_TXT) ?: [], 'txt');
}
