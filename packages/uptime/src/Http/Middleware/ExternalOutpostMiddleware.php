<?php

namespace Vigilant\Uptime\Http\Middleware;

use Illuminate\Http\Request;

class ExternalOutpostMiddleware
{
    /** The default from config/uptime.php and docker-compose.yml, which is public. */
    public const DEFAULT_SECRET = 'outpost-secret';

    public function handle(Request $request, \Closure $next): mixed
    {
        $allowExternalOutposts = config('uptime.allow_external_outposts', false);

        $ip = $request->ip();

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            if (! $allowExternalOutposts) {
                return response()->json(['message' => 'External outposts are not allowed.'], 403);
            }

            if (config('uptime.outpost_secret') === static::DEFAULT_SECRET) {
                logger()->warning('Refused an external outpost: set UPTIME_OUTPOST_SECRET to a random value to allow external outposts.');

                return response()->json(['message' => 'External outposts require a non-default outpost secret.'], 403);
            }
        }

        return $next($request);
    }
}
