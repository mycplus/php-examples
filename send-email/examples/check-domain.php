<?php

// Usage: php check-domain.php example.com dkim-selector
require __DIR__ . '/../src/dns-check.php';

$domain = $argv[1] ?? exit("Usage: php check-domain.php example.com [dkim-selector]\n");
$selector = $argv[2] ?? null;

echo 'SPF    ', check_spf(txt_records($domain)), "\n";
if ($selector !== null) {
    echo 'DKIM   ', check_dkim(txt_records("$selector._domainkey.$domain")), "\n";
}
echo 'DMARC  ', check_dmarc(txt_records("_dmarc.$domain")), "\n";
