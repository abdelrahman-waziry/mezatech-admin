<?php

namespace App\Services\Prices\Websites;

use App\Exceptions\Prices\PriceSyncException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * Reads public pages slowly, says that it is a bot, and follows robots.txt.
 * When a website refuses, the sync ends. There is no way around a refusal here, on purpose.
 */
class PoliteClient
{
    public const BOT = 'PartPriceBot';

    private const REFUSED = [401, 403, 407, 429, 451, 503];

    private const MAX_BYTES = 5_000_000;

    /** A longer wait would not fit in one job. */
    private const LONGEST_WAIT = 15;

    /** Null when the page does not exist or the website had a problem with it. */
    public function get(string $host, string $url): ?string
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? null) !== 'https' || ($parts['host'] ?? null) !== $host || isset($parts['port']) || isset($parts['user'])) {
            throw new PriceSyncException('The website pointed to an address outside itself.');
        }

        $robots = $this->robots($host);
        if (! $robots->allows(($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : ''))) {
            throw new PriceSyncException('The website\'s robots.txt does not allow this page.');
        }

        if ($robots->delay > self::LONGEST_WAIT) {
            throw new PriceSyncException("The website asks bots to wait {$robots->delay} seconds between pages, which is longer than the sync supports.");
        }

        $response = $this->request($url, max((float) config('prices.seconds_between_requests'), $robots->delay));

        return $response?->status() === 200 && strlen($response->body()) <= self::MAX_BYTES ? $response->body() : null;
    }

    private function robots(string $host): RobotsRules
    {
        // Kept for an hour, so one sync reads it once or twice.
        $text = Cache::remember("price-robots:{$host}", 3600, function () use ($host): string {
            $response = $this->request("https://{$host}/robots.txt", (float) config('prices.seconds_between_requests'));

            // No file means no rules. Anything unclear means we do not know them, so nothing is read.
            return match (true) {
                $response?->status() === 200 => $response->body(),
                in_array($response?->status(), [404, 410], true) => '',
                default => throw new PriceSyncException('The website\'s robots.txt could not be read, so nothing else was.'),
            };
        });

        return RobotsRules::parse($text, self::BOT);
    }

    private function request(string $url, float $delay): ?Response
    {
        // Kept in the cache, so the wait also holds from one job to the next.
        $key = 'price-last-request:'.parse_url($url, PHP_URL_HOST);
        $wait = min($delay, $delay - (microtime(true) - (float) Cache::get($key, 0)));
        if ($wait > 0) {
            Sleep::for((int) ceil($wait * 1000))->milliseconds();
        }

        try {
            $contact = config('prices.bot_contact');
            $response = Http::withUserAgent(self::BOT.'/1.0 (weekly price check'.($contact ? '; '.$contact : '').')')
                ->withOptions(['allow_redirects' => false])->connectTimeout(5)->timeout(15)->get($url);
        } catch (ConnectionException) {
            return null;
        } finally {
            Cache::put($key, microtime(true), 60);
        }

        if (in_array($response->status(), self::REFUSED, true)) {
            throw new PriceSyncException("The website refused the request (status {$response->status()}). Ask the shop before trying again.");
        }

        return $response;
    }
}
