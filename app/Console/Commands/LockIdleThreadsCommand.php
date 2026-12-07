<?php

namespace App\Console\Commands;

use Filagora\Core\Settings\SettingsRegistry;
use Filagora\Core\Support\Models as CoreModels;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Support\Models;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Forum policy: a thread nobody has posted in for long enough is locked. The age is a dashboard
 * setting. Pinned and unapproved threads are left alone, and so is one a moderator unlocked, until
 * the same time has passed since the unlock.
 *
 * The threads are updated directly rather than saved one by one: the first run covers tens of
 * thousands, and their dates must not move.
 */
class LockIdleThreadsCommand extends Command
{
    public const SETTING = 'lock_threads_after_days';

    /** Off until someone enters an age on the dashboard. */
    public const DEFAULT_DAYS = 0;

    /** Six months. Anything shorter is refused, such as a 2 typed to mean two years. */
    public const MINIMUM_DAYS = 180;

    protected $signature = 'forums:lock-idle-threads
        {--dry-run : Count what would be locked and change no thread}
        {--days= : With --dry-run, count for this age instead of the dashboard setting}
        {--limit= : Stop after locking this many, and list a few of them}
        {--chunk=500 : Threads locked per batch}';

    protected $description = 'Lock threads that have had no post for the number of days in the dashboard setting.';

    public function handle(SettingsRegistry $settings): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($this->option('days') !== null && ! $dryRun) {
            $this->error('--days is only for --dry-run. To lock by another age, change the dashboard setting.');

            return self::FAILURE;
        }

        $limit = $this->option('limit');

        if ($limit !== null && (! ctype_digit((string) $limit) || (int) $limit === 0)) {
            $this->error('--limit must be a number above 0. Nothing was locked.');

            return self::FAILURE;
        }

        $this->showOnDashboard($settings);

        $days = (int) ($this->option('days') ?? $settings->integer(self::SETTING));

        if ($days <= 0) {
            $this->info('Automatic locking is off.');

            return self::SUCCESS;
        }

        if ($days < self::MINIMUM_DAYS) {
            $this->error('The age must be at least '.self::MINIMUM_DAYS.' days, or 0 to turn locking off. Nothing was locked.');

            return self::FAILURE;
        }

        if ($dryRun) {
            $count = $this->idle($days)->count();
            $this->info($count.' '.Str::plural('thread', $count)." would be locked (no posts for {$days} days).");

            return self::SUCCESS;
        }

        $ids = $this->lock($days, max(1, (int) $this->option('chunk')), $limit === null ? null : (int) $limit);
        $locked = count($ids);
        $this->info('Locked '.$locked.' '.Str::plural('thread', $locked)." with no posts for {$days} days.");

        if ($limit !== null) {
            foreach (array_slice($ids, 0, 5) as $id) {
                $this->line(route('threads.show', $id));
            }
        }

        return self::SUCCESS;
    }

    /**
     * The dashboard lists only stored settings, so store the default the first time.
     */
    private function showOnDashboard(SettingsRegistry $settings): void
    {
        if (CoreModels::class('setting')::query()->where('key', self::SETTING)->doesntExist()) {
            $settings->set(self::SETTING, self::DEFAULT_DAYS);
        }
    }

    /**
     * The batches are found by walking up the ids without locking anything. Each one is then checked
     * again and locked by id, so a reply never waits on more than one batch.
     *
     * @return list<int> the threads locked, lowest id first
     */
    private function lock(int $days, int $chunk, ?int $limit): array
    {
        $locked = [];

        $this->idle($days)->select('id')->chunkById($chunk, function (Collection $batch) use ($days, $limit, &$locked): bool {
            if ($limit !== null) {
                $batch = $batch->take($limit - count($locked));
            }

            $ids = DB::transaction(function () use ($days, $batch): array {
                // Selected for update, so a thread replied to meanwhile is not locked on stale facts.
                $ids = $this->idle($days)->whereKey($batch->modelKeys())->lockForUpdate()->pluck('id')->all();

                if ($ids === []) {
                    return [];
                }

                Models::class('thread')::query()->whereIn('id', $ids)->toBase()->update(['is_locked' => true]);

                $now = now();
                Models::class('thread_moderation_log')::query()->insert(array_map(fn ($id): array => [
                    'thread_id' => $id,
                    'moderator_id' => null,
                    'action' => 'lock',
                    'reason' => "Locked automatically: no posts for {$days} days.",
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $ids));

                return $ids;
            });

            array_push($locked, ...$ids);

            return $limit === null || count($locked) < $limit;
        });

        return $locked;
    }

    private function idle(int $days): Builder
    {
        $cutoff = now()->subDays($days);
        $threads = Models::class('thread')::query();
        $table = $threads->getModel()->getTable();
        $logs = (new (Models::class('thread_moderation_log')))->getTable();

        return $threads
            ->where('is_locked', false)
            ->where('is_pinned', false)
            ->where('moderation_status', ContentModerationStatus::APPROVED->value)
            // The later of the last post and the thread's creation.
            ->where('last_activity_at', '<', $cutoff)
            ->whereNotExists(fn ($query) => $query
                ->from($logs)
                ->whereColumn("{$logs}.thread_id", "{$table}.id")
                ->where("{$logs}.action", 'unlock')
                ->where("{$logs}.created_at", '>=', $cutoff));
    }
}
