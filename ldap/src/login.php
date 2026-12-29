<?php

use LDAP\Connection;

// Returns the person, or null if the name or the password is wrong.
function ldap_login(array $config, string $name, #[SensitiveParameter] string $password): ?array
{
    $service = connect_as_service($config);
    $person = find_person($service, $config, $name);
    if ($person === null) {
        return null;
    }

    // A second connection, so that the search account stays logged in on the first one
    $connection = connect_ldap($config);
    if (!bind($connection, $person['dn'], $password)) {
        error_log("LDAP login of $person[dn]: " . login_problem($connection));
        return null;
    }
    $person['groups'] = groups_of($service, $config, $person['dn']);
    return $person;
}

function find_person(Connection $ldap, array $config, string $name): ?array
{
    $filter = sprintf($config['person'], ldap_escape($name, '', LDAP_ESCAPE_FILTER));
    $found = ldap_find($ldap, $config['base'], $filter, ['cn', 'mail', $config['id']]);
    if (count($found) !== 1) {
        return null;
    }
    return [
        'id' => bin2hex($found[0][strtolower($config['id'])][0]),
        'dn' => $found[0]['dn'],
        'name' => $found[0]['cn'][0],
        'mail' => $found[0]['mail'][0] ?? null,
    ];
}

function groups_of(Connection $ldap, array $config, string $dn): array
{
    $filter = sprintf($config['group'], ldap_escape($dn, '', LDAP_ESCAPE_FILTER));
    $names = array_map(fn ($group) => $group['cn'][0], ldap_find($ldap, $config['base'], $filter, ['cn']));
    sort($names);
    return $names;
}

// Active Directory hides the real reason in a code after the word "data".
function login_problem(Connection $ldap): string
{
    ldap_get_option($ldap, LDAP_OPT_DIAGNOSTIC_MESSAGE, $details);
    preg_match('/data ([0-9a-f]+)/', (string) $details, $match);
    return match ($match[1] ?? '') {
        '525' => 'user does not exist',
        '52e' => 'wrong password',
        '530' => 'not allowed at this time',
        '531' => 'not allowed on this computer',
        '532' => 'password has expired',
        '533' => 'account is disabled',
        '701' => 'account has expired',
        '773' => 'password must be changed first',
        '775' => 'account is locked',
        default => ldap_error($ldap),
    };
}
