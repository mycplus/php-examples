<?php

foreach (['load', 'feed', 'large', 'write'] as $file) {
    require __DIR__ . "/../src/$file.php";
}
set_error_handler(function (int $level, string $text) {
    if (error_reporting() & $level) {
        check("PHP reported: $text", false);
    }
    return true;
});
$data = __DIR__ . '/../data';
$work = sys_get_temp_dir() . '/xml-test-' . getmypid();
mkdir($work);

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
        return '';
    } catch (XmlProblem $problem) {
        return $problem->getMessage();
    }
}

function run_example(string $name): string
{
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . "/../examples/$name.php") . ' 2>&1', $lines, $code);
    return implode("\n", $lines) . ($code === 0 ? '' : "\nexit code $code");
}

echo 'PHP ', PHP_VERSION, ', libxml ', LIBXML_DOTTED_VERSION, PHP_EOL;

// Reading
$products = array_map('product', iterator_to_array(load_xml("$data/feed.xml")->channel->item, false));
check('elements with a prefix', $products[0]['id'] === 'T-100' && $products[0]['cents'] === 490 && $products[0]['currency'] === 'EUR');
check('repeated elements', count($products[0]['images']) === 2 && $products[1]['images'] === []);
check('CDATA and accents', $products[1]['title'] === 'Café crème <strong>');
$other = str_replace(['xmlns:g=', '<g:', '</g:'], ['xmlns:shop=', '<shop:', '</shop:'], file_get_contents("$data/feed.xml"));
check('a different prefix for the same namespace', product(parse_xml($other)->channel->item[0])['id'] === 'T-100');
check('example read', str_ends_with(run_example('read'), 'Total: 17.30'));
check('example feed', str_contains(run_example('feed'), 'T-100  Green tea, 100 g  4.90 EUR  2 images'));

// Errors
check('missing file', str_contains(problem(fn () => load_xml('nothing.xml')), 'Cannot read'));
check('empty file', problem(fn () => parse_xml('')) !== '');
check('unescaped & with line and column', str_contains(problem(fn () => parse_xml("<a>\n<b>Tea & Coffee</b></a>")), 'Line 2, column'));
check('cut off file', problem(fn () => parse_xml(substr(file_get_contents("$data/feed.xml"), 0, 700))) !== '');
check('ISO-8859-1 is converted', (string) parse_xml("<?xml version=\"1.0\" encoding=\"ISO-8859-1\"?><a>Caf\xE9</a>") === 'Café');
check('ISO-8859-1 that claims to be UTF-8', problem(fn () => parse_xml("<?xml version=\"1.0\" encoding=\"UTF-8\"?><a>Caf\xE9</a>")) !== '');

// Attacks
file_put_contents("$work/secret.txt", 'TOP-SECRET');
$attack = "<!DOCTYPE a [<!ENTITY x SYSTEM \"file://$work/secret.txt\">]><a>&x;</a>";
check('file on the server is not read', !str_contains((string) parse_xml($attack), 'SECRET'));
file_put_contents("$work/attack.xml", $attack);
check('the reader stops at this file', str_contains(problem(fn () => iterator_to_array(each_element("$work/attack.xml", 'a'))), "Entity 'x' not defined"));
$bomb = '<!DOCTYPE a [<!ENTITY l0 "lollollollol">';
for ($i = 1; $i < 10; $i++) {
    $bomb .= "<!ENTITY l$i \"" . str_repeat('&l' . ($i - 1) . ';', 10) . '">';
}
$start = memory_get_usage();
check('nested entities are refused', problem(fn () => parse_xml("$bomb]><a>&l9;</a>")) !== '' && memory_get_usage() - $start < 1_000_000);

// Large files
$file = fopen("$work/large.xml", 'w');
fwrite($file, '<rss xmlns:g="' . GOOGLE . '"><channel>');
for ($i = 1; $i <= 50_000; $i++) {
    fwrite($file, "<item><title>Tea $i</title><link>https://shop.example.com/$i</link><g:id>T-$i</g:id><g:price>1.50 EUR</g:price></item>" . ($i % 100 ? '' : '</channel><channel>'));
}
fwrite($file, '</channel></rss>');
fclose($file);
$start = memory_get_peak_usage();
$count = $cents = 0;
$last = '';
foreach (each_element("$work/large.xml", 'item') as $item) {
    $product = product($item);
    $count++;
    $cents += $product['cents'];
    $last = $product['id'];
}
check('50,000 products in 500 channels, less than 1 MB of memory', $count === 50_000 && $cents === 7_500_000 && $last === 'T-50000' && memory_get_peak_usage() - $start < 1_000_000);
file_put_contents("compress.zlib://$work/large.xml.gz", file_get_contents("$work/large.xml"));
check('compressed file', iterator_count(each_element("compress.zlib://$work/large.xml.gz", 'item')) === 50_000);
file_put_contents("$work/cut.xml", substr(file_get_contents("$work/large.xml"), 0, 100_000));
$count = 0;
$message = problem(function () use ($work, &$count) {
    foreach (each_element("$work/cut.xml", 'item') as $item) {
        $count++;
    }
});
check('large file that was cut off: elements first, then an error', $count > 100 && $message !== '');

// Writing
$pages = (function () {
    for ($i = 1; $i <= 2500; $i++) {
        yield ['url' => "https://www.example.com/?page=$i&lang=en", 'changed' => new DateTimeImmutable('2026-12-30')];
    }
})();
check('sitemap is written', write_sitemap($pages, "$work/sitemap.xml") === 2500 && !is_file("$work/sitemap.xml.part"));
$sitemap = load_xml("$work/sitemap.xml");
check('sitemap is read back with & intact', count($sitemap->url) === 2500 && (string) $sitemap->url[2499]->loc === 'https://www.example.com/?page=2500&lang=en');
check('XPath needs a prefix for the default namespace', $sitemap->xpath('//url') === []
    && $sitemap->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9') && count($sitemap->xpath('//s:url')) === 2500);
check('control characters are removed', clean_text("Tea\x0B \x00& é 😀\xFF") === 'Tea & é 😀?');
$edited = parse_xml(run_example('edit'));
check('example edit', (string) $edited->customer->name === 'Khalil & Sons' && count($edited->item) === 2 && (string) $edited->item[1]->price['currency'] === 'EUR');
if (PHP_VERSION_ID >= 80400) {
    check('example dom', run_example('dom') === "Café crème\n1 item left");
}

// Schema
check('valid file', problem(fn () => validate_xml("$data/order.xml", "$data/order.xsd")) === '');
file_put_contents("$work/wrong.xml", str_replace('quantity="2"', 'quantity="two"', file_get_contents("$data/order.xml")));
check('wrong value is found', str_contains(problem(fn () => validate_xml("$work/wrong.xml", "$data/order.xsd")), "'two' is not a valid value"));

array_map('unlink', glob("$work/*"));
rmdir($work);
echo $failed === 0 ? 'All checks passed' : "$failed failed", PHP_EOL;
exit($failed === 0 ? 0 : 1);
