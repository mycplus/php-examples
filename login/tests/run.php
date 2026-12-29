<?php

require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/ip.php';
require __DIR__ . '/../src/limits.php';
require __DIR__ . '/../src/accounts.php';
require __DIR__ . '/../src/passwords.php';
require __DIR__ . '/../extras/migrate-md5.php';

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo $ok ? 'ok    ' : 'FAIL  ', $name, PHP_EOL;
    $failed += $ok ? 0 : 1;
}

class Browser
{
    public array $cookies = [];
    public int $status = 0;
    public string $body = '';
    public string $headers = '';

    public function send(string $path, ?array $data = null): self
    {
        $jar = implode('; ', array_map(fn ($name, $value) => "$name=$value", array_keys($this->cookies), $this->cookies));
        $http = ['method' => $data === null ? 'GET' : 'POST', 'follow_location' => 0, 'ignore_errors' => true,
            'header' => "Cookie: $jar\r\nContent-Type: application/x-www-form-urlencoded",
            'content' => http_build_query($data ?? [])];
        $stream = fopen(site() . "/$path", 'r', false, stream_context_create(['http' => $http]));
        $this->body = stream_get_contents($stream);
        $lines = stream_get_meta_data($stream)['wrapper_data'];
        $this->headers = implode("\n", $lines);
        $this->status = (int) substr($lines[0], 9, 3);
        foreach ($lines as $line) {
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $line, $match)) {
                $this->cookies[$match[1]] = $match[2];
                if ($match[2] === '' || $match[2] === 'deleted') {
                    unset($this->cookies[$match[1]]);
                }
            }
        }
        return $this;
    }

    // Opens the page, takes the CSRF token out of the form and sends the form.
    public function submit(string $path, array $data = [], ?string $formPage = null): self
    {
        $this->send($formPage ?? $path);
        preg_match('/name="csrf" value="(\w+)"/', $this->body, $match);
        return $this->send($path, $data + ['csrf' => $match[1] ?? '']);
    }

    public function isLoggedIn(): bool
    {
        return $this->send('account.php')->status === 200;
    }
}

function mails(): string
{
    return (string) @file_get_contents(getenv('MAIL_FILE'));
}

function last_link(): string
{
    preg_match_all('~/(password\.php\?token=\w+)~', mails(), $matches);
    return end($matches[1]);
}

$db = connect();
$good = 'purple teapot rides a bicycle';

// Registration and choosing a password
$anna = new Browser();
check('registration sends a mail', $anna->submit('register.php', ['email' => 'Anna@example.com'])->status === 200 && str_contains(mails(), 'To: anna@example.com'));
$first = $anna->body;
$link = last_link();
check('no login before a password is chosen', $anna->submit('login.php', ['email' => 'anna@example.com', 'password' => ''])->status === 200);
check('short password is refused', str_contains($anna->submit($link, ['password' => 'Pa$$w0rd!'])->body, 'at least 15'));
check('leaked password is refused', str_contains($anna->submit($link, ['password' => 'correct horse battery staple'])->body, 'stolen'));
check('own name in the password is refused', str_contains($anna->submit($link, ['password' => 'anna anna anna anna'])->body, 'your email'));
check('good password is accepted', $anna->submit($link, ['password' => $good])->status === 303);
check('the link works only once', $anna->send($link)->status === 410);
check('the database holds a hash, not the token', !str_contains(json_encode($db->query('SELECT * FROM tokens')->fetchAll()), substr($link, -64)));
check('second registration gives the same answer', (new Browser())->submit('register.php', ['email' => 'anna@example.com'])->body === $first);

// Login and session
$before = $anna->send('login.php')->cookies['login'];
check('login works', $anna->submit('login.php', ['email' => 'ANNA@example.com', 'password' => $good])->status === 303 && $anna->isLoggedIn());
check('session ID changes at login', $anna->cookies['login'] !== $before);
$old = new Browser();
$old->cookies = ['login' => $before];
check('the old session ID is worthless', !$old->isLoggedIn());
$fixed = new Browser();
$fixed->cookies = ['login' => 'chosenbytheattacker00000000'];
$fixed->send('login.php');
check('a session ID made up by an attacker is not accepted', $fixed->cookies['login'] !== 'chosenbytheattacker00000000');
check('session cookie is HttpOnly and SameSite', (bool) preg_match('/^Set-Cookie: login=.*HttpOnly.*SameSite=Lax/mi', $fixed->headers));

// CSRF
check('form without a token is refused', $anna->send('logout.php', [])->status === 403 && $anna->isLoggedIn());
check('form with a list as token is refused', $anna->send('logout.php', ['csrf' => ['x']])->status === 403 && $anna->isLoggedIn());
$stolen = clone $anna;
check('logout works', $anna->submit('logout.php', [], 'account.php')->status === 303 && !$anna->isLoggedIn());
check('a copy of the cookie is dead after logout', !$stolen->isLoggedIn());

// Injection
$evil = new Browser();
check('SQL in the email field does not log in', $evil->submit('login.php', ['email' => "' OR 1=1 -- ", 'password' => 'x'])->status === 200);
check('a list in place of text does no harm', $evil->submit('login.php', ['email' => ['a'], 'password' => ['b']])->status === 200);

// Stay logged in
$phone = new Browser();
$phone->submit('login.php', ['email' => 'anna@example.com', 'password' => $good, 'remember' => '1']);
unset($phone->cookies['login']);
check('remember cookie logs in again', $phone->isLoggedIn());
$laptop = new Browser();
$laptop->submit('login.php', ['email' => 'anna@example.com', 'password' => $good]);

// New password
(new Browser())->submit('forgot.php', ['email' => 'nobody@example.com']);
check('no mail to an unknown address', !str_contains(mails(), 'nobody@example.com'));
(new Browser())->submit('forgot.php', ['email' => 'anna@example.com']);
$good = 'seven quiet llamas eat soup';
(new Browser())->submit(last_link(), ['password' => $good]);
check('a new password ends all sessions', !$laptop->isLoggedIn() && !$phone->isLoggedIn());

// Limits
$robot = new Browser();
for ($i = 0; $i < 5; $i++) {
    $robot->submit('login.php', ['email' => 'anna@example.com', 'password' => "guess $i"]);
}
check('after 5 wrong attempts even the right password is refused', $robot->submit('login.php', ['email' => 'anna@example.com', 'password' => $good])->status === 200);
$other = check_login($db, 'anna@example.com', $good, '198.51.100.9');
check('the owner can still log in from another address', $other !== null);

// Older hash is replaced at login
$db->prepare('UPDATE users SET password_hash = ?')->execute([password_hash($good, PASSWORD_BCRYPT, ['cost' => 4])]);
check_login($db, 'anna@example.com', $good, '198.51.100.9');
check('a weak hash is replaced at the next login', !password_needs_rehash(find_user($db, 'anna@example.com')['password_hash'], password_algorithm()));

// IP addresses
check('address inside a range', ip_in_range('198.51.100.77', '198.51.100.0/24') && ip_in_range('10.1.2.3', '10.0.0.0/9') && ip_in_range('2001:db8:bad::1', '2001:db8:bad::/48'));
check('address outside a range', !ip_in_range('198.51.101.1', '198.51.100.0/24') && !ip_in_range('10.200.0.1', '10.0.0.0/9') && !ip_in_range('2001:db8:bae::1', '2001:db8:bad::/48') && !ip_in_range('10.0.0.1', '::/0'));
check('single address and nonsense', ip_in_range('203.0.113.7', '203.0.113.7') && !ip_in_range('203.0.113.7', 'nonsense/8') && !ip_in_range('203.0.113.7', '203.0.113.7/99'));
$proxies = ['173.245.48.0/20'];
check('header from the proxy is used', client_ip(['REMOTE_ADDR' => '173.245.48.9', 'HTTP_CF_CONNECTING_IP' => '203.0.113.7'], $proxies) === '203.0.113.7');
check('header from anybody else is ignored', client_ip(['REMOTE_ADDR' => '192.0.2.1', 'HTTP_CF_CONNECTING_IP' => '203.0.113.7'], $proxies) === '192.0.2.1');
check('IPv6 neighbours count as one', ip_group('2001:db8:1:2:aaaa::1') === ip_group('2001:db8:1:2:bbbb::2') && ip_group('192.0.2.1') === '192.0.2.1');

// MD5 migration
$stored = wrap_md5(md5('old secret'));
$new = check_migrated('old secret', $stored);
check('MD5 password still works and gets a normal hash', $new !== null && password_verify('old secret', $new) && check_migrated('wrong', $stored) === null && check_migrated('old secret', $new) === $new);

echo $failed === 0 ? 'All checks passed' : "$failed failed", PHP_EOL;
exit($failed === 0 ? 0 : 1);
