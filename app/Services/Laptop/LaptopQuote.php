<?php

namespace App\Services\Laptop;

use App\Enums\Laptop\QuoteState;

final readonly class LaptopQuote
{
    /**
     * @param  ?float  $price  null whenever a person has to decide
     * @param  list<array{component: string, key: string, label: string, amount: float, covers: list<string>}>  $lines  incomplete when under review
     * @param  list<string>  $reasons  for staff: why the quote is not final
     */
    public function __construct(
        public QuoteState $state,
        public ?float $price,
        public array $lines = [],
        public array $reasons = [],
    ) {}
}
