<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Enums\ForumPostingPolicy;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\ForumGroup;
use Filagora\Forums\Services\PostReports;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Models\Plugin;
use Filagora\Plugins\Models\PluginType;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Post;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * Banning a staff member, and shortening a ban, take the right to manage staff access.
 */
class ModeratorBanRulesTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    /**
     * @return array<string, array{string}>
     */
    public static function banningPaths(): array
    {
        return [
            'rejecting a post' => ['reject'],
            'removing a post' => ['reject_permanently'],
            'removing a thread' => ['thread'],
            'resolving a report' => ['report'],
            'the member page' => ['profile'],
        ];
    }

    #[DataProvider('banningPaths')]
    public function test_a_moderator_cannot_ban_a_staff_member(string $path): void
    {
        foreach (['operator.dashboard.access', 'operator.*'] as $entitlement) {
            $staff = User::factory()->create();
            $this->grantEntitlement($staff, $entitlement);

            $this->banThrough($path, $this->moderator(), $staff)
                ->assertSessionHas($path === 'profile' ? 'members_status' : 'thread_status', fn (string $status): bool => str_contains($status, 'is a staff member'));

            $this->assertFalse((bool) $staff->fresh()->is_banned, $entitlement);
        }
    }

    #[DataProvider('banningPaths')]
    public function test_a_moderator_cannot_ban_a_super_administrator(string $path): void
    {
        $administrator = User::factory()->create();
        $administrator->assignRole('super_admin');

        $this->banThrough($path, $this->moderator(), $administrator);

        $this->assertFalse((bool) $administrator->fresh()->is_banned);
    }

    #[DataProvider('banningPaths')]
    public function test_a_moderator_still_bans_a_member(string $path): void
    {
        $member = User::factory()->create();

        $this->banThrough($path, $this->moderator(), $member);

        $this->assertTrue($member->fresh()->isCurrentlyBanned());
    }

    public function test_a_moderator_cannot_shorten_a_ban(): void
    {
        foreach (['reject', 'report'] as $path) {
            foreach ([null, now()->addYear()] as $until) {
                $member = User::factory()->create(['is_banned' => true, 'banned_at' => now(), 'banned_until' => $until, 'ban_reason' => 'First']);

                $this->banThrough($path, $this->moderator(), $member, '1d')
                    ->assertSessionHas('thread_status', fn (string $status): bool => str_contains($status, 'already banned for longer'));

                $fresh = $member->fresh();
                $this->assertSame($until?->toDateString(), $fresh->banned_until?->toDateString());
                $this->assertSame('First', $fresh->ban_reason);
            }
        }
    }

    public function test_a_moderator_can_lengthen_a_ban_or_replace_one_that_has_ended(): void
    {
        $member = User::factory()->create(['is_banned' => true, 'banned_at' => now(), 'banned_until' => now()->addDay()]);
        $this->banThrough('reject', $this->moderator(), $member, '30d');
        $this->assertTrue($member->fresh()->banned_until->isAfter(now()->addDays(29)));

        $lapsed = User::factory()->create(['is_banned' => true, 'banned_at' => now()->subYear(), 'banned_until' => now()->subDay()]);
        $this->banThrough('reject', $this->moderator(), $lapsed, '1d');
        $this->assertTrue($lapsed->fresh()->isCurrentlyBanned());
    }

    public function test_staff_access_managers_can_ban_staff_and_shorten_bans(): void
    {
        $manager = $this->moderator();
        $this->grantEntitlement($manager, 'operator.users.assign_operator_access');
        $staff = User::factory()->create(['is_banned' => true, 'banned_at' => now(), 'banned_until' => null]);
        $this->grantEntitlement($staff, 'operator.dashboard.access');

        $this->banThrough('reject', $manager, $staff, '1d');

        $this->assertNotNull($staff->fresh()->banned_until);
    }

    public function test_a_custom_ban_on_a_report_needs_a_future_end_date(): void
    {
        $member = User::factory()->create();

        $this->banThrough('report', $this->moderator(), $member, 'custom')->assertSessionHasErrors('ban_until');

        $this->assertFalse((bool) $member->fresh()->is_banned);
    }

    public function test_a_plugin_moderator_cannot_ban_a_staff_member(): void
    {
        $moderator = User::factory()->create();
        $this->grantEntitlement($moderator, 'operator.plugin.moderate');
        $owner = User::factory()->create();
        $this->grantEntitlement($owner, 'operator.dashboard.access');
        $plugin = Plugin::query()->create([
            'name' => 'Staff Plugin',
            'slug' => 'staff-plugin',
            'plugin_type_id' => PluginType::query()->create(['name' => 'Modules', 'slug' => 'modules'])->id,
            'owner_id' => $owner->id,
            'status' => PluginStatus::ACTIVE->value,
        ]);

        $this->actingAs($moderator)->delete(route('plugins.destroy', $plugin), ['ban' => 1])->assertRedirect();

        $this->assertDatabaseMissing('plugins', ['id' => $plugin->id]);
        $this->assertFalse((bool) $owner->fresh()->is_banned);
    }

    private function moderator(): User
    {
        $moderator = User::factory()->create();
        $this->grantEntitlement($moderator, 'operator.forum.moderate_frontend');

        return $moderator;
    }

    private function banThrough(string $path, User $moderator, User $author, string $duration = 'permanent'): TestResponse
    {
        $group = ForumGroup::query()->create(['name' => 'General', 'slug' => 'general-'.fake()->unique()->numerify('######'), 'is_active' => true]);
        $forum = Forum::query()->create([
            'forum_group_id' => $group->id,
            'name' => 'Support',
            'slug' => 'support-'.fake()->unique()->numerify('######'),
            'visibility' => ForumVisibility::PUBLIC,
            'posting_policy' => ForumPostingPolicy::REGISTERED,
            'is_read_only' => false,
            'is_active' => true,
        ]);
        $thread = Thread::query()->create(['forum_id' => $forum->id, 'author_id' => $author->id, 'title' => 'A thread', 'slug' => 'a-thread-'.fake()->unique()->numerify('######'), 'reply_count' => 0]);
        Post::query()->create(['thread_id' => $thread->id, 'author_id' => $author->id, 'body' => 'First post']);
        $post = Post::query()->create([
            'thread_id' => $thread->id,
            'author_id' => $author->id,
            'body' => 'A reply',
            'moderation_status' => $path === 'report' ? ContentModerationStatus::APPROVED : ContentModerationStatus::PENDING,
        ]);
        $ban = ['ban' => '1', 'ban_duration' => $duration, 'ban_reason' => 'Second'];

        $this->actingAs($moderator);

        if ($path === 'profile') {
            return $this->post(route('members.ban', $author), $ban);
        }

        if ($path === 'thread') {
            return $this->post(route('threads.moderate', $thread), ['action' => 'reject_permanently'] + $ban);
        }

        if ($path === 'report') {
            $report = app(PostReports::class)->report(User::factory()->create(), $post, 'Spam');

            return $this->post(route('moderation.reports.resolve', $report), ['outcome' => PostReports::OUTCOMES[0]] + $ban);
        }

        return $this->post(route('posts.moderate', $post), ['action' => $path] + $ban);
    }
}
