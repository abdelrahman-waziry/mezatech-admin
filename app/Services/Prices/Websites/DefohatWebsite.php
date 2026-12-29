<?php

namespace App\Services\Prices\Websites;

use App\Exceptions\Prices\PriceSyncException;
use DOMDocument;
use DOMXPath;

class DefohatWebsite extends PriceWebsite
{
    public const NAME = 'Defohat (elhaddadparts.io)';

    private const HOST = 'elhaddadparts.io';

    private const PRODUCT = '#\Ahttps://elhaddadparts\.io/p/([0-9a-f-]{36})/?\z#';

    private const MAX_PRICE = 1_000_000;

    public function pages(): array
    {
        $xml = $this->client->get(self::HOST, 'https://'.self::HOST.'/sitemap.xml');
        preg_match_all('#<loc>\s*(.*?)\s*</loc>#s', $xml ?? '', $links);
        $pages = array_values(array_unique(array_filter(
            array_map(fn (string $link): string => html_entity_decode($link), $links[1]),
            fn (string $link): bool => preg_match(self::PRODUCT, $link) === 1,
        )));

        return $pages !== [] ? $pages : throw new PriceSyncException('The website\'s list of products is empty or has changed.');
    }

    public function product(string $url): ?ListedProduct
    {
        $html = $this->client->get(self::HOST, $url);
        if ($html === null || ! preg_match(self::PRODUCT, $url, $id)) {
            return null;
        }

        $document = new DOMDocument;
        if (! @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR)) {
            return null;
        }
        $xpath = new DOMXPath($document);

        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $data = json_decode($script->textContent, true);
            if (! is_array($data) || ($data['@type'] ?? null) !== 'Product') {
                continue;
            }
            $offer = $data['offers'] ?? null;
            $title = is_string($data['name'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $data['name'])) : '';
            $price = is_array($offer) ? ($offer['price'] ?? null) : null;
            if ($title === '' || ! is_array($offer) || ($offer['priceCurrency'] ?? 'EGP') !== 'EGP') {
                return null;
            }
            $amount = is_numeric($price) && (float) $price > 0 && (float) $price <= self::MAX_PRICE ? round((float) $price, 2) : null;

            $devices = [];
            foreach ($xpath->query('//h2[normalize-space()="الموديلات المتوافقة"]/..//bdi') as $device) {
                $devices[] = mb_substr(trim($device->textContent), 0, 100);
            }

            return new ListedProduct(
                $id[1], $url, mb_substr($title, 0, 500), array_slice(array_values(array_unique(array_filter($devices))), 0, 50),
                $amount, 'EGP', str_ends_with((string) ($offer['availability'] ?? ''), '/InStock'),
            );
        }

        return null;
    }
}
