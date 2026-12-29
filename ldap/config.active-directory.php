<?php

return [
    'uri' => getenv('LDAP_URI') ?: 'ldaps://dc1.example.com ldaps://dc2.example.com',
    'ca_file' => getenv('LDAP_CA') ?: null,
    'base' => getenv('LDAP_BASE') ?: 'DC=example,DC=com',
    'user' => getenv('LDAP_USER') ?: 'webapp@example.com',
    'password' => getenv('LDAP_PASSWORD') ?: '',

    'person' => '(&(objectCategory=person)(objectClass=user)(sAMAccountName=%s))',
    'group' => '(&(objectClass=group)(member:1.2.840.113556.1.4.1941:=%s))', // also groups inside groups
    'id' => 'objectGUID',
];
