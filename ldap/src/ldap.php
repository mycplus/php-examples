<?php

use LDAP\Connection;

class LdapProblem extends RuntimeException
{
}

function connect_ldap(array $config): Connection
{
    // This option only works globally and before ldap_connect().
    if ($config['ca_file'] !== null) {
        ldap_set_option(null, LDAP_OPT_X_TLS_CACERTFILE, $config['ca_file']);
    }
    $ldap = ldap_connect($config['uri']) ?: throw new LdapProblem("Wrong address: $config[uri]");
    ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
    ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, 5);
    ldap_set_option($ldap, LDAP_OPT_TIMEOUT, 10);
    return $ldap;
}

// True or false for the password. Every other problem is an exception.
function bind(Connection $ldap, string $user, #[SensitiveParameter] string $password): bool
{
    if ($password === '') {
        return false; // some servers answer "success" to a name without a password
    }
    if (@ldap_bind($ldap, $user, $password)) {
        return true;
    }
    if (ldap_errno($ldap) === 49) {
        return false;
    }
    throw new LdapProblem(ldap_problem($ldap));
}

function connect_as_service(array $config): Connection
{
    $ldap = connect_ldap($config);
    if (!bind($ldap, $config['user'], $config['password'])) {
        throw new LdapProblem('The service account was refused: ' . ldap_problem($ldap));
    }
    return $ldap;
}

function ldap_problem(Connection $ldap): string
{
    ldap_get_option($ldap, LDAP_OPT_DIAGNOSTIC_MESSAGE, $details);
    return ldap_error($ldap) . ' (' . ldap_errno($ldap) . ') ' . trim((string) $details);
}

// Returns all entries, page by page. Active Directory sends at most 1000 at once.
function ldap_find(Connection $ldap, string $base, string $filter, array $attributes, int $pageSize = 500): array
{
    $entries = [];
    $cookie = '';
    do {
        $page = [['oid' => LDAP_CONTROL_PAGEDRESULTS, 'value' => ['size' => $pageSize, 'cookie' => $cookie]]];
        $result = @ldap_search($ldap, $base, $filter, $attributes, controls: $page);
        if ($result === false || !ldap_parse_result($ldap, $result, $code, controls: $answer) || $code !== 0) {
            throw new LdapProblem(ldap_problem($ldap));
        }
        $list = ldap_get_entries($ldap, $result);
        for ($i = 0; $i < $list['count']; $i++) {
            $entries[] = simple_entry($list[$i]);
        }
        $cookie = $answer[LDAP_CONTROL_PAGEDRESULTS]['value']['cookie'] ?? '';
    } while ($cookie !== '');
    return $entries;
}

// ['mail' => ['count' => 1, 0 => 'a@b.c'], ...] becomes ['mail' => ['a@b.c'], ...]
function simple_entry(array $entry): array
{
    $simple = ['dn' => $entry['dn']];
    for ($i = 0; $i < $entry['count']; $i++) {
        $values = $entry[$entry[$i]];
        unset($values['count']);
        $simple[$entry[$i]] = $values;
    }
    return $simple;
}
