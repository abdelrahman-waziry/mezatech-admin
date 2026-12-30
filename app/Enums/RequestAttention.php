<?php

namespace App\Enums;

use App\Models\TradeInRequest;
use Illuminate\Database\Eloquent\Builder;

/** Trade-in requests that wait for somebody. The dashboard counts them and the list filters by them. */
enum RequestAttention: string
{
    case PHONES_TO_ANSWER = 'phones_to_answer';
    case LAPTOPS_TO_PRICE = 'laptops_to_price';
    case TO_CONFIRM = 'to_confirm';
    case EXPIRING = 'expiring';
    case EXPIRED = 'expired';

    public const EXPIRING_DAYS = 2;

    public function label(): string
    {
        return match ($this) {
            self::PHONES_TO_ANSWER => 'Phones waiting for your answer',
            self::LAPTOPS_TO_PRICE => 'Laptops waiting for a price',
            self::TO_CONFIRM => 'Accepted, not confirmed yet',
            self::EXPIRING => 'Laptop offers about to expire',
            self::EXPIRED => 'Laptop offers that expired',
        };
    }

    public function apply(Builder $query): Builder
    {
        $laptopOffers = fn (): Builder => $query->where('device_type', TradeInRequest::LAPTOP)->where('status', 'pending')->whereNotNull('trade_in_quote');

        return match ($this) {
            self::PHONES_TO_ANSWER => $query->where('device_type', TradeInRequest::PHONE)->where('status', 'pending'),
            self::LAPTOPS_TO_PRICE => $query->waitingForPrice(),
            self::TO_CONFIRM => $query->where('status', 'accepted'),
            self::EXPIRING => $laptopOffers()->whereBetween('quote_expires_at', [now(), now()->addDays(self::EXPIRING_DAYS)]),
            self::EXPIRED => $laptopOffers()->where('quote_expires_at', '<', now()),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case) => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
