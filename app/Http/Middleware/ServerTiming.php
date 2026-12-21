<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Says in a Server-Timing header how long the server worked on a request and how much of it was the database
 * (browser → Network → Timing). Costs a few microseconds; nothing about the data is shown.
 */
class ServerTiming
{
    public function handle(Request $request, Closure $next): Response
    {
        $queries = 0;
        $ms = 0.0;
        DB::listen(function ($q) use (&$queries, &$ms) {
            $queries++;
            $ms += $q->time;
        });
        $response = $next($request);
        $total = (microtime(true) - (defined('LARAVEL_START') ? LARAVEL_START : $request->server('REQUEST_TIME_FLOAT'))) * 1000;
        $opcache = function_exists('opcache_get_status') && (@opcache_get_status(false)['opcache_enabled'] ?? false);
        $response->headers->set('Server-Timing', sprintf('app;dur=%.0f, db;dur=%.0f;desc="%d queries", php;desc="%s opcache %s"', $total, $ms, $queries, PHP_VERSION, $opcache ? 'on' : 'OFF'));

        return $response;
    }
}
