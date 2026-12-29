<?php

use phpseclib4\Exception\ConnectionClosedException;
use phpseclib4\Exception\FileSystemException;
use phpseclib4\Exception\ServiceUnavailableException;
use phpseclib4\Net\SFTP;

require $_SERVER['SFTP_AUTOLOAD'] ?? __DIR__ . '/../vendor/autoload.php';

$work = getenv('WORK');
$config = [
    'host' => '127.0.0.1', 'port' => 2222, 'user' => getenv('SFTP_USER'), 'key' => "$work/client", 'fingerprint' => getenv('FINGERPRINT'),
    'download' => ['from' => "$work/remote/outgoing", 'to' => "$work/in"],
    'upload' => ['from' => "$work/out", 'to' => "$work/remote/incoming"],
    'minimum_age' => 60, 'pause' => 0,
];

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
        return 'none';
    } catch (Throwable $problem) {
        return $problem::class;
    }
}

function nightly(array $config): array
{
    global $work;
    file_put_contents("$work/config.php", '<?php return ' . var_export($config, true) . ';');
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../bin/nightly.php') . ' ' . escapeshellarg("$work/config.php") . ' 2>&1', $lines, $code);
    return [$code, implode("\n", $lines)];
}

// Connection
$sftp = connect_sftp($config);
check('login with a key', $sftp instanceof SFTP);
check('login with an encrypted key', connect_sftp(['key' => "$work/client_encrypted", 'passphrase' => 'secret words'] + $config) instanceof SFTP);
check('unknown server is refused before the login', problem(fn () => connect_sftp(['fingerprint' => 'SHA256:other', 'key' => '/no/such/key'] + $config)) === WrongServer::class);
$other = $config;
unset($other['key']);
check('wrong password', problem(fn () => connect_sftp(['password' => 'wrong'] + $other)) === LoginRefused::class);
check('nobody listens', problem(fn () => connect_sftp(['port' => 2229] + $config)) === ServiceUnavailableException::class);

// Files
$remote = "$work/remote/files";
$sftp->mkdir($remote);
file_put_contents("$work/one.txt", 'version 1');
upload_file($sftp, "$work/one.txt", "$remote/one.txt");
file_put_contents("$work/one.txt", 'version 2');
upload_file($sftp, "$work/one.txt", "$remote/one.txt");
check('upload replaces an older file and leaves no .part file', $sftp->get("$remote/one.txt") === 'version 2' && !$sftp->file_exists("$remote/one.txt.part"));
check('plain rename() does not replace', problem(function () use ($sftp, $remote) {
    $sftp->put("$remote/two.txt", 'x');
    $sftp->rename("$remote/two.txt", "$remote/one.txt");
}) === FileSystemException::class);
download_file($sftp, "$remote/one.txt", "$work/back.txt");
check('download', file_get_contents("$work/back.txt") === 'version 2' && !is_file("$work/back.txt.part"));
check('missing file', problem(fn () => download_file($sftp, "$remote/nothing.txt", "$work/nothing.txt")) === FileSystemException::class && !is_file("$work/nothing.txt"));
check('delete with false spares a folder', problem(fn () => $sftp->delete($remote, false)) === FileSystemException::class && $sftp->is_dir($remote));
$sftp->delete($remote);
check('delete without false removes the folder with its content', !$sftp->file_exists($remote));

// Which files are finished
$outgoing = $config['download']['from'];
foreach (['prices.csv' => 600, 'stock.csv' => 600, '007' => 600, 'fresh.csv' => 1, 'half.csv.part' => 600, '.hidden' => 600] as $name => $age) {
    file_put_contents("$outgoing/$name", "content of $name");
    touch("$outgoing/$name", time() - $age);
}
mkdir("$outgoing/archive");
check('unfinished files stay out of the list', finished_files($sftp, $outgoing) === ['007', 'prices.csv', 'stock.csv']);

// Nightly job
file_put_contents("$work/out/orders.csv", random_bytes(500_000));
$orders = hash_file('sha256', "$work/out/orders.csv");
[$code, $output] = nightly($config);
check('nightly job', $code === 0 && substr_count($output, 'downloaded') === 3 && substr_count($output, 'uploaded') === 1);
check('files arrived and left their old place', is_file("$work/in/prices.csv") && !is_file("$outgoing/prices.csv") && is_file("$outgoing/fresh.csv")
    && hash_file('sha256', "$work/remote/incoming/orders.csv") === $orders && is_file("$work/out/sent/orders.csv") && !is_file("$work/out/orders.csv"));
[$code, $output] = nightly($config);
check('second run has nothing to do', $code === 0 && $output === '');

$lock = fopen(sys_get_temp_dir() . '/sftp-nightly-' . md5($config['host'] . $config['user']) . '.lock', 'c');
flock($lock, LOCK_EX);
check('two runs do not overlap', str_contains(nightly($config)[1], 'still working'));
flock($lock, LOCK_UN);
[$code, $output] = nightly(['fingerprint' => 'SHA256:other'] + $config);
check('wrong server: exit code 1, no second attempt', $code === 1 && str_contains($output, 'WrongServer') && !str_contains($output, 'Attempt 1'));
[$code, $output] = nightly(['port' => 2229] + $config);
check('server down: three attempts, then exit code 1', $code === 1 && str_contains($output, 'Attempt 2') && !str_contains($output, 'Attempt 3'));

// The connection breaks in the middle of a file
file_put_contents("$work/out/large.bin", random_bytes(2_000_000));
$large = hash_file('sha256', "$work/out/large.bin");
[$code, $output] = nightly(['port' => 2223] + $config);
check('broken connection: the second attempt succeeds', $code === 0 && str_contains($output, 'Attempt 1 failed') && str_contains($output, 'uploaded large.bin'));
check('the file is complete', hash_file('sha256', "$work/remote/incoming/large.bin") === $large && glob("$work/remote/incoming/*.part") === []);

echo $failed === 0 ? 'All checks passed' : "$failed failed", PHP_EOL;
exit($failed === 0 ? 0 : 1);
