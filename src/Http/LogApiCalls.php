<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs\Http;

use Closure;
use Webmonks\ApiLogs\Recorder;

class LogApiCalls
{
    public function handle($request, Closure $next)
    {
        $request->attributes->set('api_logs_start', microtime(true));

        return $next($request);
    }

    /** Runs after the response has been sent, so the caller does not wait for the log. */
    public function terminate($request, $response): void
    {
        Recorder::incoming($request, $response);
    }
}
