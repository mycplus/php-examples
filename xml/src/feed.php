<?php

const GOOGLE = 'http://base.google.com/ns/1.0';

function product(SimpleXMLElement $item): array
{
    $google = $item->children(GOOGLE);
    [$amount, $currency] = explode(' ', (string) $google->price) + [1 => ''];

    $images = [];
    foreach ($google->additional_image_link as $link) {
        $images[] = (string) $link;
    }

    return [
        'id' => (string) $google->id,
        'title' => (string) $item->title,
        'link' => (string) $item->link,
        'cents' => (int) round((float) $amount * 100),
        'currency' => $currency,
        'in_stock' => (string) $google->availability === 'in_stock',
        'images' => $images,
    ];
}
