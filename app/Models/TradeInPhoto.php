<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A customer's photo of damage. Private: only staff who may see the request can open it. */
class TradeInPhoto extends Model
{
    public const DISK = 'trade_in_photos';

    /** What a photo can show. */
    public const KINDS = ['display' => 'Screen', 'body' => 'Body'];

    protected $fillable = ['kind', 'path'];

    protected static function booted(): void
    {
        static::deleted(fn (self $photo) => Storage::disk(self::DISK)->delete($photo->path));
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(TradeInRequest::class, 'trade_in_request_id');
    }
}
