<?php

// Usage: php examples/search.php config.openldap.php Schmidt
require __DIR__ . '/../src/ldap.php';

$config = require realpath($argv[1]);
$ldap = connect_as_service($config);

$name = ldap_escape($argv[2], '', LDAP_ESCAPE_FILTER);
$people = ldap_find($ldap, $config['base'], "(&(objectClass=person)(sn=$name*))", ['givenname', 'sn', 'mail']);

usort($people, fn ($a, $b) => [$a['sn'][0], $a['givenname'][0] ?? ''] <=> [$b['sn'][0], $b['givenname'][0] ?? '']);

foreach ($people as $person) {
    echo mb_str_pad($person['givenname'][0] ?? '', 10), mb_str_pad($person['sn'][0], 12), $person['mail'][0] ?? 'no mail', "\n";
}
