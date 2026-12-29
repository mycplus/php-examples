<?php

// Usage: php examples/login.php config.active-directory.php anna
require __DIR__ . '/../src/ldap.php';
require __DIR__ . '/../src/login.php';

echo 'Password: ';
$password = rtrim(fgets(STDIN), "\r\n");

$person = ldap_login(require realpath($argv[1]), $argv[2], $password);
if ($person === null) {
    exit("Wrong name or password\n");
}
if (!in_array('Website', $person['groups'], true)) {
    exit("$person[name] has no access to this website\n");
}
echo "Welcome $person[name], your groups: ", implode(', ', $person['groups']), "\n";
