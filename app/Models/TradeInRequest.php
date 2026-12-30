<?php

namespace App\Models;

use App\Enums\Laptop\QuoteState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TradeInRequest extends Model
{
    public const PHONE = 'phone';

    public const LAPTOP = 'laptop';

    protected $table = 'trade_in_requests';

    protected $attributes = ['device_type' => self::PHONE];

    protected $hidden = ['access_token_hash'];

    protected $fillable = [
        'variant_id',
        'trade_in_quote',
        'customer_name',
        'customer_email',
        'customer_phone',
        'product_id',
        'status',
        'admin_comment',
        'selected_options',
        'customer_answers',
        'condition_answers',
        'device_type',
        'laptop_model_id',
        'device_name',
        'laptop_answers',
        'price_lines',
        'calculated_price',
        'review_reasons',
        'quote_state',
        'quote_expires_at',
        'access_token_hash',
        'price_note',
        'priced_by',
        'priced_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'trade_in_quote' => 'decimal:2',
        'variant_id' => 'integer',
        'product_id' => 'integer',
        'status' => 'string',
        'selected_options' => 'array',
        'customer_answers' => 'array',
        'condition_answers' => 'array',
        'laptop_answers' => 'array',
        'price_lines' => 'array',
        'calculated_price' => 'decimal:2',
        'review_reasons' => 'array',
        'quote_state' => QuoteState::class,
        'quote_expires_at' => 'datetime',
        'priced_at' => 'datetime',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    protected static function booted(): void
    {
        // The database would remove the rows by itself, but not the files.
        static::deleting(fn (self $request) => $request->photos->each->delete());
    }

    public function photos(): HasMany
    {
        return $this->hasMany(TradeInPhoto::class);
    }

    public function pricedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'priced_by');
    }

    public function isLaptop(): bool
    {
        return $this->device_type === self::LAPTOP;
    }

    /** Only laptops are priced by hand, and only until the deal is confirmed or over. */
    public function canBePriced(): bool
    {
        return $this->isLaptop() && in_array($this->status, ['pending', 'accepted'], true);
    }

    /** Why this status cannot be set yet, or null. */
    public function statusProblem(?string $status): ?string
    {
        return $this->isLaptop() && $this->trade_in_quote === null && in_array($status, ['accepted', 'confirmed'], true)
            ? 'Set a price before accepting or confirming this laptop.'
            : null;
    }

    /** Laptops nobody has priced yet. */
    public function scopeWaitingForPrice(Builder $query): void
    {
        $query->where('status', 'pending')->whereIn('quote_state', QuoteState::WAITING);
    }

    public function variantDisplayName(): string
    {
        if ($this->isLaptop()) {
            return $this->device_name ?? '-';
        }

        if (! $this->variant_id) {
            return '-';
        }

        return $this->variant?->name ?? 'Variant not found (ID: '.$this->variant_id.')';
    }
}
