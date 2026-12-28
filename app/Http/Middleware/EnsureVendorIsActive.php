<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Gives the dashboard's widget preview the same answer a suspended vendor's embedded widget gets. */
class EnsureVendorIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user('vendor')?->isActive()) {
            return response()->json([
                'code' => 'suspended_vendor',
                'message' => 'Vendor account is suspended.',
            ], 403);
        }

        return $next($request);
    }
}
