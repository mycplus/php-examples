<?php

require __DIR__ . '/../src/ldap.php';
require __DIR__ . '/../src/login.php';
error_reporting(E_ALL);
set_error_handler(function (int $level, string $text) {
    if (error_reporting() & $level) {
        check("PHP reported: $text", false);
    }
    return true;
});

$kind = $argv[1];
$config = require __DIR__ . "/../config.$kind.php";
$password = 'User-Pass-2026!';
$log = tempnam(sys_get_temp_dir(), 'ldap');
ini_set('error_log', $log);

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo $ok ? 'ok    ' : 'FAIL  ', $name, PHP_EOL;
    $failed += $ok ? 0 : 1;
}

function problem(callable $task): string
{
    try {
        $task();
        return '';
    } catch (LdapProblem $problem) {
        return $problem->getMessage();
    }
}

$anna = ldap_login($config, 'anna', $password);
check('login returns name and mail', ($anna['name'] ?? '') === 'Anna Schmidt' && $anna['mail'] === 'anna@example.test');
check('the ID stays the same', $anna['id'] === ldap_login($config, 'ANNA', $password)['id'] && strlen($anna['id']) >= 32);
check('groups', in_array('Editors', $anna['groups'], true));
check('person without groups', ldap_login($config, 'omar', $password)['groups'] === []);
check('wrong password', ldap_login($config, 'anna', 'wrong') === null);
check('empty password', ldap_login($config, 'anna', '') === null);
check('unknown name', ldap_login($config, 'nobody', $password) === null);
check('empty name', ldap_login($config, '', $password) === null);

// LDAP injection
check('* is not a name', ldap_login($config, '*', $password) === null && ldap_login($config, 'ann*', $password) === null);
check('filter in the name', ldap_login($config, 'anna)(objectClass=*', $password) === null && ldap_login($config, '*)(|(cn=*', $password) === null);
check('odd characters do no harm', ldap_login($config, "\0\\()*/é", $password) === null);

// Search
$service = connect_as_service($config);
$zoe = find_person($service, $config, 'zoe');
check('names with accents', $zoe['name'] === 'Zoé Ångström' && $zoe['mail'] === null);
check('several pages give the same result as one', count(ldap_find($service, $config['base'], '(mail=*@example.test)', ['mail'], 1)) === count(ldap_find($service, $config['base'], '(mail=*@example.test)', ['mail'])));
check('damaged filter gives a clear error', str_contains(problem(fn () => ldap_find($service, $config['base'], '(cn=', [])), 'Bad search filter'));
check('wrong base gives a clear error', str_contains(problem(fn () => ldap_find($service, "ou=missing,$config[base]", '(cn=*)', ['cn'])), 'No such object'));

// Connection
check('server down is an error and not a wrong password', str_contains(problem(fn () => ldap_login(['uri' => 'ldaps://127.0.0.1:6399'] + $config, 'anna', $password)), "Can't contact"));
check('second server takes over', ldap_login(['uri' => "ldaps://127.0.0.1:6399 $config[uri]"] + $config, 'anna', $password) !== null);
check('wrong service password', str_contains(problem(fn () => connect_as_service(['password' => 'wrong'] + $config)), 'service account'));

if ($kind === 'active-directory') {
    check('group inside a group', $anna['groups'] === ['Editors', 'Website']);
    check('unencrypted login is refused', str_contains(problem(fn () => connect_as_service(['uri' => 'ldap://dc1.example.test'] + $config)), 'Strong(er) authentication required (8)'));
    foreach (['locked' => 'account is disabled', 'expired' => 'account has expired', 'newcomer' => 'password must be changed first'] as $name => $reason) {
        check("$name: $reason", ldap_login($config, $name, $password) === null && str_contains(file_get_contents($log), $reason));
    }
}

unlink($log);
echo $failed === 0 ? 'All checks passed' : "$failed failed", PHP_EOL;
exit($failed === 0 ? 0 : 1);
