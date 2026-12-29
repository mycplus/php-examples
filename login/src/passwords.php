<?php

function password_algorithm(): string
{
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
}

function password_problem(#[SensitiveParameter] string $password, string $email): ?string
{
    $name = strstr($email, '@', true);
    if (mb_strlen($password) < 15) {
        return 'Please use at least 15 characters. Four random words are a good choice.';
    }
    if (strlen($password) > 1000) {
        return 'This password is too long.';
    }
    if (strlen($name) > 3 && stripos($password, $name) !== false) {
        return 'Please do not use your email address in the password.';
    }
    if (is_leaked($password)) {
        return 'This password appears in a list of stolen passwords. Please choose another one.';
    }
    return null;
}

// Asks Have I Been Pwned. Only the first 5 characters of the SHA-1 value leave the server.
function is_leaked(#[SensitiveParameter] string $password): bool
{
    $service = getenv('LEAK_SERVICE') ?: 'https://api.pwnedpasswords.com/range/';
    $hash = strtoupper(sha1($password));
    $context = stream_context_create(['http' => ['timeout' => 3, 'header' => 'User-Agent: login-example']]);
    $answer = @file_get_contents($service . substr($hash, 0, 5), false, $context);
    if ($answer === false) {
        return false; // the service is down: do not stop people from registering
    }
    return preg_match('/^' . substr($hash, 5) . ':0*[1-9]/m', $answer) === 1;
}
