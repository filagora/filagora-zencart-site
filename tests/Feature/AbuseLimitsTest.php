<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Forums\Models\ForumGroup;
use Filagora\Messages\Models\PrivateConversation;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Post;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

class AbuseLimitsTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    /**
     * @param  callable(): TestResponse  $send
     */
    private function assertLimitedAfter(int $allowed, callable $send): void
    {
        for ($i = 1; $i <= $allowed; $i++) {
            $this->assertNotSame(429, $send()->getStatusCode(), "Request {$i} of {$allowed} should not be limited");
        }

        $send()->assertStatus(429);
    }

    public function test_a_member_cannot_start_threads_or_reply_without_limit(): void
    {
        [$thread] = $this->createPublicThreadWithPost();
        $member = User::factory()->create();

        $this->assertLimitedAfter(10, fn () => $this->actingAs($member)->post(route('threads.reply', $thread), ['body' => '']));
    }

    public function test_a_member_cannot_start_new_threads_without_limit(): void
    {
        [$thread] = $this->createPublicThreadWithPost();
        $member = User::factory()->create();

        $this->assertLimitedAfter(10, fn () => $this->actingAs($member)->post(route('threads.create', $thread->forum_id), ['title' => '', 'body' => '']));
    }

    public function test_a_member_cannot_send_private_messages_without_limit(): void
    {
        $member = User::factory()->create();

        $this->assertLimitedAfter(5, fn () => $this->actingAs($member)->post(route('messages.store'), ['subject' => '', 'to' => '', 'body' => '']));
    }

    public function test_a_member_cannot_reply_to_private_messages_without_limit(): void
    {
        $member = User::factory()->create();

        $this->assertLimitedAfter(5, fn () => $this->actingAs($member)->post(route('messages.reply', 999999), ['body' => '']));
    }

    public function test_private_message_replies_and_new_messages_share_one_allowance(): void
    {
        $member = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($member)->post(route('messages.store'), ['subject' => '', 'to' => '', 'body' => '']);
        }

        $this->actingAs($member)->post(route('messages.reply', 999999), ['body' => ''])->assertStatus(429);
    }

    public function test_a_member_cannot_file_reports_without_limit(): void
    {
        [, $post] = $this->createPublicThreadWithPost();
        $member = User::factory()->create();

        $this->assertLimitedAfter(5, fn () => $this->actingAs($member)->post(route('posts.report', $post), ['reason' => '']));
    }

    public function test_one_member_using_up_an_allowance_does_not_limit_another(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($first)->post(route('messages.store'), ['subject' => '', 'to' => '', 'body' => '']);
        }

        $this->assertNotSame(429, $this->actingAs($second)->post(route('messages.store'), ['subject' => '', 'to' => '', 'body' => ''])->getStatusCode());
    }

    public function test_editing_posts_is_limited(): void
    {
        [, $post] = $this->createPublicThreadWithPost();
        $member = User::factory()->create();

        $this->assertLimitedAfter(20, fn () => $this->actingAs($member)->put(route('posts.update', $post), ['body' => '']));
    }

    public function test_a_private_message_cannot_go_to_more_than_ten_people(): void
    {
        $sender = User::factory()->create();
        $names = User::factory()->count(11)->create()->pluck('username');

        $this->actingAs($sender)->post(route('messages.store'), ['subject' => 'Hi', 'to' => $names->implode(','), 'body' => 'Hello'])
            ->assertSessionHasErrors('to');
        $this->assertSame(0, PrivateConversation::query()->count());

        $this->actingAs($sender)->post(route('messages.store'), ['subject' => 'Hi', 'to' => $names->take(10)->implode(','), 'body' => 'Hello'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, PrivateConversation::query()->count());
    }

    public function test_the_limit_names_are_registered(): void
    {
        foreach (['forum-posting', 'post-edit', 'private-message', 'post-report'] as $name) {
            $this->assertNotNull(RateLimiter::limiter($name), $name);
        }
    }

    /**
     * @return array{0: Thread, 1: Post}
     */
    private function createPublicThreadWithPost(): array
    {
        $author = User::factory()->create();
        $group = ForumGroup::query()->create(['name' => 'General', 'slug' => 'general-'.Str::lower(Str::random(6)), 'is_active' => true]);
        $forum = Forum::query()->create(['forum_group_id' => $group->id, 'name' => 'Announcements', 'slug' => 'announcements-'.Str::lower(Str::random(6)), 'is_active' => true]);
        $thread = Thread::query()->create(['forum_id' => $forum->id, 'author_id' => $author->id, 'title' => 'Limit Test Thread', 'slug' => 'limit-test-thread-'.Str::lower(Str::random(6))]);
        $post = Post::query()->create(['thread_id' => $thread->id, 'author_id' => $author->id, 'body' => 'Original post body.']);

        return [$thread, $post];
    }
}
