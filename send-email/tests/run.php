<?php

// Needs Mailpit on ports 1025 (SMTP) and 8025 (API). Usage: php tests/run.php
use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/mailer.php';
require __DIR__ . '/../src/queue.php';
require __DIR__ . '/../src/dns-check.php';
require __DIR__ . '/../src/MicrosoftToken.php';
error_reporting(E_ALL);

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo $ok ? 'ok    ' : 'FAIL  ', $name, "\n";
    $failed += $ok ? 0 : 1;
}

function mailpit(string $path, string $method = 'GET'): array
{
    $context = stream_context_create(['http' => ['method' => $method]]);
    return json_decode(file_get_contents(setting('MAILPIT_API', 'http://127.0.0.1:8025') . $path, false, $context), true) ?? [];
}

function newest(): array
{
    return mailpit('/api/v1/message/latest');
}

function start(string ...$command): mixed
{
    $process = proc_open([PHP_BINARY, ...$command], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
    usleep(700000);
    return $process;
}

function count_mails(): int
{
    return mailpit('/api/v1/messages')['total'];
}

$context = stream_context_create(['http' => ['method' => 'DELETE']]);
file_get_contents(setting('MAILPIT_API', 'http://127.0.0.1:8025') . '/api/v1/messages', false, $context);

// HTML mail
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../examples/html-mail.php'), $out, $code);
$mail = newest();
check('html: sent', $code === 0);
check('html: subject keeps special characters', $mail['Subject'] === 'Your invoice: 49.90 €');
check('html: name is escaped', str_contains($mail['HTML'], 'Ada &lt;Lovelace&gt;'));
check('html: text version', str_contains($mail['Text'], '49.90 €'));
check('html: two attachments', count($mail['Attachments']) === 2);
check('html: embedded logo', count($mail['Inline']) === 1);

// Symfony
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../examples/symfony-mail.php'), $out, $code);
check('symfony: sent', $code === 0 && newest()['Subject'] === 'Your order 4711');

// Contact form
$web = start('-S', '127.0.0.1:8191', '-t', __DIR__ . '/../examples');
function form(array $fields, ?string $cookie): array
{
    $http = ['method' => $fields ? 'POST' : 'GET', 'ignore_errors' => true,
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n" . ($cookie ? "Cookie: $cookie\r\n" : ''),
        'content' => http_build_query($fields)];
    $stream = fopen('http://127.0.0.1:8191/contact.php', 'r', false, stream_context_create(['http' => $http]));
    $html = stream_get_contents($stream);
    foreach (stream_get_meta_data($stream)['wrapper_data'] as $header) {
        if (preg_match('/^Set-Cookie: ([^;]+)/i', $header, $match)) {
            $cookie = $match[1];
        }
    }
    preg_match('/name="token" value="(\w+)"/', $html, $match);
    return [$html, $cookie, $match[1] ?? ''];
}
[, $cookie, $token] = form([], null);
$good = ['token' => $token, 'name' => 'Ada', 'email' => 'ada@example.org', 'message' => 'Hello', 'website' => ''];
$before = count_mails();
check('form: wrong token refused', str_contains(form(['token' => 'x'] + $good, $cookie)[0], 'expired'));
check('form: line break in name refused', str_contains(form(['name' => "Ada\r\nBcc: victim@example.net"] + $good, $cookie)[0], 'enter your name'));
check('form: line break in email refused', str_contains(form(['email' => "ada@example.org\r\nBcc: victim@example.net"] + $good, $cookie)[0], 'valid email'));
check('form: array input refused', str_contains(form(['email' => ['a']] + $good, $cookie)[0], 'valid email'));
check('form: output is escaped', str_contains(form(['email' => 'x', 'name' => '"><script>'] + $good, $cookie)[0], '&quot;&gt;&lt;script&gt;'));
check('form: bot field sends nothing', str_contains(form(['website' => 'http://spam.example'] + $good, $cookie)[0], 'Thank you'));
check('form: no mail so far', count_mails() === $before);
check('form: good message', str_contains(form($good, $cookie)[0], 'Thank you'));
$mail = newest();
check('form: sender is our own address', $mail['From']['Address'] === 'shop@example.com' && $mail['ReplyTo'][0]['Address'] === 'ada@example.org');
check('form: second message must wait', str_contains(form($good, $cookie)[0], 'wait a minute'));
proc_terminate($web);

// Queue
$file = tempnam(sys_get_temp_dir(), 'queue');
$db = open_queue($file);
foreach (['one@example.org', 'two@example.org', 'three@example.org'] as $to) {
    queue_mail($db, $to, 'News', "Hello\n");
}
$offline = create_mailer();
$offline->Port = 1;
check('queue: server down', send_queue($db, $offline) === ['sent' => 0, 'failed' => 3]);
check('queue: waits before the next try', send_queue($db, create_mailer()) === ['sent' => 0, 'failed' => 0]);
$db->exec('UPDATE mails SET next_try = 0');
$before = count_mails();
check('queue: sent later', send_queue($db, create_mailer()) === ['sent' => 3, 'failed' => 0]);
check('queue: each mail has one recipient', count_mails() === $before + 3 && count(newest()['To']) === 1);
check('queue: nothing sent twice', send_queue($db, create_mailer()) === ['sent' => 0, 'failed' => 0]);
unlink($file);

// Microsoft 365 login against two small stand-ins
$login = start('-S', '127.0.0.1:8192', __DIR__ . '/token-server.php');
$smtp = start(__DIR__ . '/fake-smtp.php', '8193', base64_encode("user=shop@example.com\x01auth=Bearer abc\x01\x01"));
$token = fn(string $secret) => new MicrosoftToken('tenant', 'client', $secret, 'shop@example.com', 'http://127.0.0.1:8192');
$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = '127.0.0.1';
$mail->Port = 8193;
$mail->SMTPAutoTLS = false;
$mail->SMTPAuth = true;
$mail->AuthType = 'XOAUTH2';
$mail->setOAuth($token('right'));
$mail->setFrom('shop@example.com');
$mail->addAddress('ada@example.org');
$mail->Subject = 'OAuth';
$mail->Body = 'Test';
check('microsoft: login and send', $mail->send());
$mail->smtpClose();
try {
    $token('wrong')->getOauth64();
    check('microsoft: wrong secret', false);
} catch (RuntimeException $e) {
    check('microsoft: wrong secret', $e->getMessage() === 'No token: Invalid client secret');
}
proc_terminate($login);
proc_terminate($smtp);

// DNS records
check('spf: found', check_spf(['x=1', 'v=spf1 include:_spf.example.net ~all']) === 'found: v=spf1 include:_spf.example.net ~all');
check('spf: missing', check_spf([]) === 'missing');
check('spf: two records', str_starts_with(check_spf(['v=spf1 -all', 'v=spf1 a -all']), 'error: 2'));
check('spf: +all', str_starts_with(check_spf(['v=spf1 +all']), 'dangerous'));
check('dkim', check_dkim(['v=DKIM1; k=rsa; p=MIIB']) === 'found' && check_dkim(['v=DKIM1; p=']) === 'key has been withdrawn' && check_dkim([]) === 'missing');
check('dmarc', check_dmarc(['v=DMARC1; p=quarantine; rua=mailto:a@example.com']) === 'found: policy quarantine' && check_dmarc(['v=spf1 -all']) === 'missing');

echo $failed ? "$failed failed\n" : "All tests passed\n";
exit($failed ? 1 : 0);
