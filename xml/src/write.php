<?php

// Writes a sitemap without keeping it in memory. $pages: ['url' => ..., 'changed' => DateTimeInterface]
function write_sitemap(iterable $pages, string $file): int
{
    $xml = new XMLWriter();
    $xml->openUri("$file.part");
    $xml->setIndent(true);
    $xml->startDocument('1.0', 'UTF-8');
    $xml->startElement('urlset');
    $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    $count = 0;
    foreach ($pages as $page) {
        $xml->startElement('url');
        $xml->writeElement('loc', clean_text($page['url']));
        $xml->writeElement('lastmod', $page['changed']->format('Y-m-d'));
        $xml->endElement();
        if (++$count % 1000 === 0) {
            $xml->flush();
        }
    }

    $xml->endElement();
    $xml->endDocument();
    $xml->flush();
    rename("$file.part", $file);
    return $count;
}

// XML does not allow most control characters, not even escaped.
function clean_text(string $text): string
{
    return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($text, 'UTF-8'));
}
