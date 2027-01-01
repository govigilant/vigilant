<?php

namespace Vigilant\Uptime\Http\Middleware;

use Illuminate\Http\Request;

class OutpostAuthMiddleware
{
    public function handle(Request $request, \Closure $next): mixed
    {
        $secret = config('uptime.outpost_secret');
        $token = $request->bearerToken();

        if (! is_string($secret) || $secret === '' || ! is_string($token) || ! hash_equals($secret, $token)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
