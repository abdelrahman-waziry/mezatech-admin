<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets only the training project in. It has a key of its own, which opens nothing else. */
class EnsureGradingExportKey
{
    /** A shorter key could be guessed, so it counts as not set. */
    private const MIN_LENGTH = 32;

    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('grading.export_key');

        // Without a key on the server nobody gets in.
        if (strlen($key) < self::MIN_LENGTH || ! hash_equals($key, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
