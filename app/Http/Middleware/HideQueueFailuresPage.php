<?php

namespace App\Http\Middleware;

use App\QueueMonitor\QueueMonitorAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The queue monitor's Failures page shows job contents and acts on jobs, so without full access it
 * is switched off: no page and no link to it.
 */
class HideQueueFailuresPage
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! QueueMonitorAccess::full()) {
            config(['filament-jobs-monitor.failures.enabled' => false]);
        }

        return $next($request);
    }
}
