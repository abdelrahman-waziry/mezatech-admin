<?php

namespace App\Services\Grading;

use App\Exceptions\Grading\SpendingLimitException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Keeps paid labelling under the daily limit. */
class LabelerSpending
{
    private const TABLE = 'grading_labeler_calls';

    public function limit(): float
    {
        return max(0.0, (float) config('grading.openrouter.daily_limit_usd'));
    }

    /** Includes requests whose cost is not known, at the most they can have cost. */
    public function today(): float
    {
        return (float) DB::table(self::TABLE)->where('created_at', '>=', now()->startOfDay())->sum('cost_usd');
    }

    /** The most one request can cost: the price ceiling sent with it, times the most tokens it can use. */
    public function mostPerCall(): float
    {
        $config = config('grading.openrouter');

        return ($config['prompt_tokens_estimate'] * $config['max_price']['prompt']
            + $config['max_tokens'] * $config['max_price']['completion']) / 1_000_000;
    }

    /**
     * Counts a request before it is sent. Returns its id.
     *
     * @throws SpendingLimitException
     */
    public function reserve(string $provider, string $model): int
    {
        // One at a time, so two workers cannot both take the last of the money.
        return Cache::lock('grading-labeler-spending', 10)->block(8, function () use ($provider, $model): int {
            $cost = $this->mostPerCall();

            if ($this->today() + $cost > $this->limit()) {
                throw new SpendingLimitException('The daily limit for paid labelling is reached. Try again tomorrow, or raise the limit.');
            }

            return DB::table(self::TABLE)->insertGetId([
                'provider' => $provider,
                'model' => $model,
                'cost_usd' => $cost,
                'created_at' => now(),
            ]);
        });
    }

    /** Without a known cost the reserved amount stays counted. */
    public function settle(int $id, ?float $cost, ?int $promptTokens = null, ?int $completionTokens = null, ?int $milliseconds = null): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            ...($cost === null ? [] : ['cost_usd' => max(0.0, $cost), 'cost_is_final' => true]),
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'milliseconds' => $milliseconds,
        ]);
    }
}
