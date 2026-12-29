<?php

namespace App\Services\Prices\Websites;

final readonly class ListedProduct
{
    /**
     * @param  list<string>  $devices  the phones the website says it fits
     * @param  ?float  $amount  null when the shop shows no price
     */
    public function __construct(
        public string $externalId,
        public string $url,
        public string $title,
        public array $devices,
        public ?float $amount,
        public string $currency,
        public bool $inStock,
    ) {}
}
