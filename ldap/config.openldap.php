<?php

return [
    'uri' => getenv('LDAP_URI') ?: 'ldaps://ldap.example.com',
    'ca_file' => getenv('LDAP_CA') ?: null,
    'base' => getenv('LDAP_BASE') ?: 'dc=example,dc=com',
    'user' => getenv('LDAP_USER') ?: 'cn=webapp,dc=example,dc=com',
    'password' => getenv('LDAP_PASSWORD') ?: '',

    'person' => '(&(objectClass=inetOrgPerson)(uid=%s))',
    'group' => '(&(objectClass=groupOfNames)(member=%s))',
    'id' => 'entryUUID',
];
