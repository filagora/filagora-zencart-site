<?php

namespace Tests\Feature;

use App\Console\Commands\LockIdleThreadsCommand;
use App\Models\User;
use Filagora\Core\Models\Setting;
use Filagora\Core\Settings\SettingsRegistry;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Enums\ForumPostingPolicy;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\ForumGroup;
use Filagora\Forums\Models\ThreadModerationLog;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LockIdleThreadsCommandTest extends TestCase
{
    use RefreshDatabase;

    private Forum $forum;

    protected function setUp(): void
    {
        parent::setUp();

        $group = ForumGroup::query()->create(['name' => 'General', 'slug' => 'general', 'is_active' => true]);
        $this->forum = Forum::query()->create([
            'forum_group_id' => $group->id,
            'name' => 'Support',
            'slug' => 'support',
            'visibility' => ForumVisibility::PUBLIC,
            'posting_policy' => ForumPostingPolicy::REGISTERED,
            'is_read_only' => false,
            'is_active' => true,
        ]);
    }

    public function test_nothing_is_locked_until_an_age_is_set(): void
    {
        $idle = $this->thread(daysIdle: 2000);

        $this->artisan('forums:lock-idle-threads')->expectsOutputToContain('Automatic locking is off')->assertSuccessful();

        $this->assertFalse($idle->fresh()->is_locked);
        $this->assertSame(0, app(SettingsRegistry::class)->integer(LockIdleThreadsCommand::SETTING, 99));
        $this->assertDatabaseCount((new Setting)->getTable(), 1);
    }

    public function test_it_locks_threads_with_no_post_for_longer_than_the_age(): void
    {
        $this->lockAfter(730);
        $idle = $this->thread(daysIdle: 731);
        $recent = $this->thread(daysIdle: 729);
        $unanswered = $this->thread(daysIdle: 800, attributes: ['last_post_at' => null]);

        $this->artisan('forums:lock-idle-threads')->expectsOutputToContain('Locked 2 threads')->assertSuccessful();

        $this->assertTrue($idle->fresh()->is_locked);
        $this->assertTrue($unanswered->fresh()->is_locked);
        $this->assertFalse($recent->fresh()->is_locked);
    }

    public function test_each_lock_is_logged_as_automatic_and_the_thread_keeps_its_dates(): void
    {
        $this->lockAfter(730);
        $idle = $this->thread(daysIdle: 900);
        $updatedAt = $idle->fresh()->updated_at;

        $this->artisan('forums:lock-idle-threads')->assertSuccessful();

        $log = ThreadModerationLog::query()->where('thread_id', $idle->id)->sole();
        $this->assertSame('lock', $log->action);
        $this->assertNull($log->moderator_id);
        $this->assertSame('Locked automatically: no posts for 730 days.', $log->reason);
        $this->assertNotNull($log->created_at);
        $this->assertEquals($updatedAt, $idle->fresh()->updated_at);
    }

    public function test_it_leaves_pinned_pending_and_already_locked_threads_alone(): void
    {
        $this->lockAfter(730);
        $pinned = $this->thread(daysIdle: 900, attributes: ['is_pinned' => true]);
        $pending = $this->thread(daysIdle: 900, attributes: ['moderation_status' => ContentModerationStatus::PENDING]);
        $locked = $this->thread(daysIdle: 900, attributes: ['is_locked' => true]);

        $this->artisan('forums:lock-idle-threads')->expectsOutputToContain('Locked 0 threads')->assertSuccessful();

        $this->assertFalse($pinned->fresh()->is_locked);
        $this->assertFalse($pending->fresh()->is_locked);
        $this->assertTrue($locked->fresh()->is_locked);
        $this->assertSame(0, ThreadModerationLog::query()->count());
    }

    public function test_a_thread_a_moderator_unlocked_is_left_alone_until_the_time_has_passed_again(): void
    {
        $this->lockAfter(730);
        $recentlyUnlocked = $this->thread(daysIdle: 2000);
        $unlockedLongAgo = $this->thread(daysIdle: 2000);
        $this->unlockLog($recentlyUnlocked, daysAgo: 10);
        $this->unlockLog($unlockedLongAgo, daysAgo: 800);

        $this->artisan('forums:lock-idle-threads')->assertSuccessful();

        $this->assertFalse($recentlyUnlocked->fresh()->is_locked);
        $this->assertTrue($unlockedLongAgo->fresh()->is_locked);
    }

    public function test_the_dashboard_setting_sets_the_age(): void
    {
        app(SettingsRegistry::class)->set(LockIdleThreadsCommand::SETTING, 365);
        $idle = $this->thread(daysIdle: 400);

        $this->artisan('forums:lock-idle-threads')->assertSuccessful();

        $this->assertTrue($idle->fresh()->is_locked);
    }

    public function test_zero_or_a_blank_setting_turns_locking_off(): void
    {
        $idle = $this->thread(daysIdle: 2000);

        foreach ([0, null] as $value) {
            app(SettingsRegistry::class)->set(LockIdleThreadsCommand::SETTING, $value);

            $this->artisan('forums:lock-idle-threads')->expectsOutputToContain('Automatic locking is off')->assertSuccessful();
            $this->assertFalse($idle->fresh()->is_locked);
        }
    }

    public function test_an_age_under_six_months_is_refused(): void
    {
        app(SettingsRegistry::class)->set(LockIdleThreadsCommand::SETTING, 179);
        $thread = $this->thread(daysIdle: 400);

        $this->artisan('forums:lock-idle-threads')->expectsOutputToContain('at least 180 days')->assertFailed();

        $this->assertFalse($thread->fresh()->is_locked);
    }

    public function test_six_months_is_the_shortest_age_allowed(): void
    {
        app(SettingsRegistry::class)->set(LockIdleThreadsCommand::SETTING, 180);
        $thread = $this->thread(daysIdle: 200);

        $this->artisan('forums:lock-idle-threads')->assertSuccessful();

        $this->assertTrue($thread->fresh()->is_locked);
    }

    public function test_a_dry_run_only_counts_and_puts_the_setting_on_the_dashboard(): void
    {
        $idle = $this->thread(daysIdle: 900);
        $this->thread(daysIdle: 400);

        $this->artisan('forums:lock-idle-threads --dry-run')->expectsOutputToContain('Automatic locking is off')->assertSuccessful();
        $this->artisan('forums:lock-idle-threads --dry-run --days=730')->expectsOutputToContain('1 thread would be locked (no posts for 730 days)')->assertSuccessful();
        $this->artisan('forums:lock-idle-threads --dry-run --days=365')->expectsOutputToContain('2 threads would be locked')->assertSuccessful();

        $this->assertFalse($idle->fresh()->is_locked);
        $this->assertSame(0, ThreadModerationLog::query()->count());
        $setting = Setting::query()->where('key', LockIdleThreadsCommand::SETTING)->sole();
        $this->assertSame(0, app(SettingsRegistry::class)->integer(LockIdleThreadsCommand::SETTING, 99));
        $this->assertSame('Lock Threads After This Many Days Without A Post', $setting->label);
    }

    public function test_another_age_can_only_be_counted_not_locked(): void
    {
        $thread = $this->thread(daysIdle: 400);

        $this->artisan('forums:lock-idle-threads --days=365')->assertFailed();

        $this->assertFalse($thread->fresh()->is_locked);
    }

    public function test_it_works_through_more_threads_than_one_batch(): void
    {
        $this->lockAfter(730);
        $threads = [$this->thread(daysIdle: 900), $this->thread(daysIdle: 900), $this->thread(daysIdle: 900)];

        $this->artisan('forums:lock-idle-threads --chunk=2')->expectsOutputToContain('Locked 3 threads')->assertSuccessful();

        foreach ($threads as $thread) {
            $this->assertTrue($thread->fresh()->is_locked);
        }
    }

    public function test_a_limit_locks_only_that_many_and_lists_them(): void
    {
        $this->lockAfter(730);
        $threads = [$this->thread(daysIdle: 900), $this->thread(daysIdle: 900), $this->thread(daysIdle: 900), $this->thread(daysIdle: 900)];

        $this->artisan('forums:lock-idle-threads --limit=3 --chunk=2')
            ->expectsOutputToContain('Locked 3 threads')
            ->expectsOutputToContain(route('threads.show', $threads[0]->id))
            ->assertSuccessful();

        $this->assertSame([true, true, true, false], array_map(fn (Thread $thread): bool => $thread->fresh()->is_locked, $threads));
        $this->assertSame(3, ThreadModerationLog::query()->count());
    }

    public function test_a_limit_that_is_not_a_positive_number_locks_nothing(): void
    {
        $this->lockAfter(730);
        $thread = $this->thread(daysIdle: 900);

        foreach (['0', '-5', 'all'] as $limit) {
            $this->artisan("forums:lock-idle-threads --limit={$limit}")->assertFailed();
        }

        $this->assertFalse($thread->fresh()->is_locked);
    }

    public function test_it_is_scheduled_every_night(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'forums:lock-idle-threads'));

        $this->assertNotNull($event);
        $this->assertSame('40 3 * * *', $event->expression);
    }

    private function lockAfter(int $days): void
    {
        app(SettingsRegistry::class)->set(LockIdleThreadsCommand::SETTING, $days);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function thread(int $daysIdle, array $attributes = []): Thread
    {
        $thread = Thread::query()->create([
            'forum_id' => $this->forum->id,
            'author_id' => User::factory()->create()->id,
            'title' => 'A thread',
            'slug' => 'a-thread-'.fake()->unique()->numerify('######'),
            'reply_count' => 0,
        ]);

        $then = now()->subDays($daysIdle);
        $thread->forceFill(['created_at' => $then, 'updated_at' => $then, 'last_post_at' => $then, ...$attributes])->saveQuietly();

        return $thread;
    }

    private function unlockLog(Thread $thread, int $daysAgo): void
    {
        ThreadModerationLog::query()->create(['thread_id' => $thread->id, 'action' => 'unlock'])
            ->forceFill(['created_at' => now()->subDays($daysAgo)])->saveQuietly();
    }
}
