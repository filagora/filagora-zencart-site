<?php

namespace App\QueueMonitor;

use Filagora\Entitlements\Contracts\SuperUserCheck;

/**
 * Who may change the queue monitor's records and the queue, and read what a job carries. Viewing
 * the list of jobs is an entitlement of its own; the rest is for super administrators.
 */
final class QueueMonitorAccess
{
    public static function full(): bool
    {
        $user = auth()->user();

        return $user !== null && app(SuperUserCheck::class)->bypasses($user);
    }
}
