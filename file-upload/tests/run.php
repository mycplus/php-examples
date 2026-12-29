<?php

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo $ok ? 'ok    ' : 'FAIL  ', $name, PHP_EOL;
    $failed += $ok ? 0 : 1;
}

function request(string $path, ?array $files = null, bool $csrf = true): array
{
    static $cookie = '', $token = '';
    $http = ['method' => 'GET', 'ignore_errors' => true, 'header' => "Cookie: $cookie"];
    if ($files !== null) {
        $parts = $csrf ? "--limit\r\nContent-Disposition: form-data; name=\"csrf\"\r\n\r\n$token\r\n" : '';
        foreach ($files as [$name, $type, $content]) {
            $parts .= "--limit\r\nContent-Disposition: form-data; name=\"files[]\"; filename=\"$name\"\r\nContent-Type: $type\r\n\r\n$content\r\n";
        }
        $http = ['method' => 'POST', 'ignore_errors' => true, 'content' => "$parts--limit--\r\n",
            'header' => "Cookie: $cookie\r\nContent-Type: multipart/form-data; boundary=limit"];
    }
    $stream = fopen('http://127.0.0.1:8099/' . $path, 'r', false, stream_context_create(['http' => $http]));
    $body = stream_get_contents($stream);
    $headers = implode("\n", stream_get_meta_data($stream)['wrapper_data']);
    if (preg_match('/^Set-Cookie: ([^;]+)/mi', $headers, $match)) {
        $cookie = $match[1];
    }
    if (preg_match('/name="csrf" value="(\w+)"/', $body, $match)) {
        $token = $match[1];
    }
    return ['status' => (int) substr($headers, 9, 3), 'body' => $body, 'headers' => $headers];
}

function newest(): int
{
    preg_match('/file\.php\?id=(\d+)/', request('')['body'], $match);
    return (int) ($match[1] ?? 0);
}

function stored(): array
{
    return array_values(array_filter(scandir(getenv('UPLOAD_FOLDER')), fn ($name) => preg_match('/^[0-9a-f]{32}\./', $name)));
}

// A harmless line. If "it ran" ever shows up alone, a file was executed.
$code = '<?php echo "it", " ran"; ?>';

function picture(string $format, int $width = 60, int $height = 30): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width, $height, 0x1A6FD4);
    imagefilledrectangle($image, 0, 0, intdiv($width, 3), $height, 0xD02020);
    ob_start();
    ("image$format")($image);
    return ob_get_clean();
}

function jpeg_segment(string $jpeg, int $marker, string $content): string
{
    return substr($jpeg, 0, 2) . "\xFF" . chr($marker) . pack('n', strlen($content) + 2) . $content . substr($jpeg, 2);
}

// Exif with orientation 6 (turn right) and a GPS entry
$gps = pack('v', 1) . pack('vvVa4', 1, 2, 2, "N\0\0\0") . pack('V', 0);
$exif = "Exif\0\0II*\0" . pack('V', 8) . pack('v', 2) . pack('vvVV', 0x0112, 3, 1, 6) . pack('vvVV', 0x8825, 4, 1, 38) . pack('V', 0) . $gps;

request('');
$jpeg = picture('jpeg');
$pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";

// Normal files
$answer = request('', [['holiday.jpg', 'image/jpeg', $jpeg], ['logo.png', 'image/png', picture('png')], ['offer.pdf', 'application/pdf', $pdf]]);
check('three files at once', substr_count($answer['body'], ': saved') === 3 && count(stored()) === 3);
$file = request('file.php?id=' . newest());
check('PDF comes back unchanged, as a download', $file['body'] === $pdf && str_contains($file['headers'], 'attachment') && str_contains($file['headers'], 'nosniff'));

// Imitation attacks
$before = count(stored());
check('PHP code named photo.jpg is refused', str_contains(request('', [['photo.jpg', 'image/jpeg', $code]])['body'], 'Only JPEG'));
check('SVG with a script is refused', str_contains(request('', [['logo.svg', 'image/png', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>']])['body'], 'Only JPEG'));
check('HTML page is refused', str_contains(request('', [['page.pdf', 'application/pdf', '<!DOCTYPE html><html><body>x</body></html>']])['body'], 'Only JPEG'));
check('GIF header in front of PHP code is refused', !str_contains(request('', [['a.gif', 'image/gif', "GIF89a;$code"]])['body'], ': saved'));
check('damaged picture is refused', !str_contains(request('', [['half.jpg', 'image/jpeg', substr($jpeg, 0, 20)]])['body'], ': saved'));
check('empty file is refused', !str_contains(request('', [['empty.jpg', 'image/jpeg', '']])['body'], ': saved'));
$huge = picture('png');
$header = 'IHDR' . pack('NN', 60000, 60000) . substr($huge, 24, 5);
$huge = substr($huge, 0, 12) . $header . pack('N', crc32($header)) . substr($huge, 33);
check('small file that claims 60000 x 60000 pixels is refused', str_contains(request('', [['bomb.png', 'image/png', $huge]])['body'], 'too many pixels'));
check('nothing of this was saved', count(stored()) === $before);

request('', [['evil.php', 'image/jpeg', jpeg_segment($jpeg, 0xFE, $code)]]);
$names = array_diff(stored(), []);
$bytes = implode('', array_map(fn ($name) => file_get_contents(getenv('UPLOAD_FOLDER') . "/$name"), $names));
check('picture with code inside is saved without the code', count($names) === $before + 1 && !str_contains($bytes, '<?php'));
check('no stored name ends with .php', preg_grep('/\.php/', $names) === []);
check('download name ends with .webp', str_contains(request('file.php?id=' . newest())['headers'], "UTF-8''evil.webp"));

request('', [['../../public/x.php', 'image/png', picture('png')]]);
check('path in the name leads nowhere', !file_exists(__DIR__ . '/../public/x.php') && !str_contains(request('')['body'], '../'));
request('', [['<script>alert(1)<x>.png', 'image/png', picture('png')]]);
check('HTML in the name is escaped', !str_contains(request('')['body'], '<script>alert') && str_contains(request('')['body'], '&lt;script&gt;'));
check('form without a token is refused', request('', [['a.png', 'image/png', picture('png')]], false)['status'] === 403);
check('unknown and odd numbers give 404', request('file.php?id=99999')['status'] === 404 && request('file.php?id=abc')['status'] === 404);

// Since PHP 8.4 the built-in server answers unknown addresses with index.php, so compare the content.
$stored = stored()[0];
$content = file_get_contents(getenv('UPLOAD_FOLDER') . "/$stored");
$leaks = array_filter(["../files/$stored", "..%2Ffiles/$stored", "files/$stored", "storage/$stored", $stored],
    fn ($path) => str_contains(request($path)['body'], $content));
check('no address leads to a stored file', $leaks === []);

// Pictures
request('', [['phone.jpg', 'image/jpeg', jpeg_segment($jpeg, 0xE1, $exif)]]);
$small = request('file.php?id=' . newest())['body'];
[$width, $height] = getimagesizefromstring($small);
$image = imagecreatefromstring($small);
$top = imagecolorsforindex($image, imagecolorat($image, 15, 4));
check('phone picture is turned upright', [$width, $height] === [30, 60] && $top['red'] > 150 && $top['blue'] < 90);
check('location data is gone', !str_contains($small, 'Exif') && exif_read_data('data://image/jpeg;base64,' . base64_encode(jpeg_segment($jpeg, 0xE1, $exif)))['GPSLatitudeRef'] === 'N');
request('', [['big.png', 'image/png', picture('png', 3000, 1500)]]);
check('large picture is reduced to 2000 pixels', array_slice(getimagesizefromstring(request('file.php?id=' . newest())['body']), 0, 2) === [2000, 1000]);

// Limits: the test server allows 1 MB per file and 3 MB per form
check('file above upload_max_filesize', str_contains(request('', [['long.pdf', 'application/pdf', $pdf . str_repeat(' ', 1_500_000)]])['body'], 'The file is too large.'));
require __DIR__ . '/../src/upload.php';
$limit = ini_parse_quantity(ini_get('post_max_size'));
$_SERVER['CONTENT_LENGTH'] = (string) ($limit + 1);
$above = form_was_too_large();
$_SERVER['CONTENT_LENGTH'] = (string) $limit;
check('form above post_max_size is recognised', $above && !form_was_too_large());
if (PHP_VERSION_ID < 80600) {
    // Since PHP 8.6 the built-in server refuses such a form itself, so the page never sees it.
    $answer = request('', [['long.pdf', 'application/pdf', $pdf . str_repeat(' ', 4_000_000)]]);
    check('form above post_max_size gives a clear message', $answer['status'] === 413 && str_contains($answer['body'], 'All files together'));
}

echo $failed === 0 ? 'All checks passed' : "$failed failed", PHP_EOL;
exit($failed === 0 ? 0 : 1);
