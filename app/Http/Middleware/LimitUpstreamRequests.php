<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class LimitUpstreamRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        // Count the attempt before forwarding it, sharing one budget across pages and diagnostics.
        $key = 'upstream:'.$request->user()->getAuthIdentifier();
        if (RateLimiter::hit($key, 60) <= 60) {
            return $next($request);
        }

        $message = __('Too many requests. Please try again later.');
        $body = $request->routeIs('front.proxy')
            ? ['error' => $message, 'code' => '429']
            : ['ok' => false, 'message' => $message];

        return response()->json($body, 429)
            ->header('Retry-After', max(1, RateLimiter::availableIn($key)))
            ->header('Cache-Control', 'private, no-store');
    }
}
