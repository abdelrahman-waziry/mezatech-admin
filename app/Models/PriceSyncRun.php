<?php

namespace App\Models;

use App\Enums\Prices\SyncStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceSyncRun extends Model
{
    protected $guarded = [];

    protected $casts = ['status' => SyncStatus::class, 'pages' => 'array', 'finished_at' => 'datetime'];

    /** A run that has not moved for this long has died. */
    private const DEAD_AFTER_MINUTES = 30;

    public function isAlive(): bool
    {
        return $this->status === SyncStatus::RUNNING && $this->updated_at->gt(now()->subMinutes(self::DEAD_AFTER_MINUTES));
    }

    /** Does nothing when the run has already ended. */
    public function end(SyncStatus $status, ?string $error = null): void
    {
        self::whereKey($this->id)->where('status', SyncStatus::RUNNING)
            ->update(['status' => $status, 'error' => $error === null ? null : mb_substr($error, 0, 500), 'finished_at' => now()]);
        $this->refresh();
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(PriceSource::class, 'price_source_id');
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }
}
