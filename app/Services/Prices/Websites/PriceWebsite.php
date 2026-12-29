<?php

namespace App\Services\Prices\Websites;

use App\Exceptions\Prices\PriceSyncException;

/** Knows how one website is built. Requests go through PoliteClient. */
abstract class PriceWebsite
{
    /** @var array<string, class-string<PriceWebsite>> */
    private const ALL = ['defohat' => DefohatWebsite::class];

    public function __construct(protected readonly PoliteClient $client) {}

    public static function for(?string $key): self
    {
        return isset(self::ALL[$key]) ? app(self::ALL[$key]) : throw new PriceSyncException('This website is not supported.');
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_map(fn (string $class): string => $class::NAME, self::ALL);
    }

    /** @return list<string> the address of every product page */
    abstract public function pages(): array;

    /** Null when the page is gone or cannot be read as a product. */
    abstract public function product(string $url): ?ListedProduct;
}
