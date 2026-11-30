<?php

namespace App\QueueMonitor;

use Croustibat\FilamentJobsMonitor\Models\FailedJob;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * A failed job as the dashboard reads it. Its payload holds whatever the job was given (addresses,
 * message text, links), so it is blank to anyone without full access. The queue's own retry reads
 * the table itself, not this model.
 */
class GuardedFailedJob extends FailedJob
{
    protected function casts(): array
    {
        return ['failed_at' => 'datetime'];
    }

    /**
     * @return Attribute<array<string, mixed>|null, never>
     */
    protected function payload(): Attribute
    {
        return Attribute::get(static fn (?string $value): ?array => $value !== null && QueueMonitorAccess::full()
            ? json_decode($value, true)
            : null);
    }
}
