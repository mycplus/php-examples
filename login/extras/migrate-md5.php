<?php

// Step 1, once: put every old MD5 value inside a strong hash.
function wrap_md5(string $md5): string
{
    return 'md5:' . password_hash($md5, PASSWORD_DEFAULT);
}

// Step 2, at each login: returns the new hash to save, or null if the password is wrong.
function check_migrated(#[SensitiveParameter] string $password, string $stored): ?string
{
    if (str_starts_with($stored, 'md5:')) {
        return password_verify(md5($password), substr($stored, 4)) ? password_hash($password, PASSWORD_DEFAULT) : null;
    }
    return password_verify($password, $stored) ? $stored : null;
}
