<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Enums\ForumPostingPolicy;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\ForumGroup;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Post;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * Deleting a thread's only post would leave an empty thread behind, so the thread is deleted
 * instead, and the moderator is told that before doing it.
 */
class DeleteOnlyPostTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_the_only_post_offers_deleting_the_thread_instead(): void
    {
        [$thread] = $this->thread(posts: 1);

        $html = $this->threadPage($thread);

        $this->assertStringNotContainsString('data-post-delete-button', $html);
        $this->assertSame(2, substr_count($html, 'data-thread-delete-open'), 'The thread menu and the post menu.');
    }

    public function test_the_last_post_left_after_the_others_were_deleted_does_too(): void
    {
        [$thread, $posts] = $this->thread(posts: 2);
        $posts[1]->forceFill(['is_deleted' => true, 'deleted_at' => now()])->save();

        $html = $this->threadPage($thread);

        $this->assertStringNotContainsString('data-post-delete-button', $html);
        $this->assertSame(2, substr_count($html, 'data-thread-delete-open'));
    }

    public function test_posts_in_a_thread_with_others_are_deleted_as_before(): void
    {
        [$thread, $posts] = $this->thread(posts: 2);
        // A reply still waiting for approval counts: deleting the thread would destroy it.
        $posts[1]->forceFill(['moderation_status' => ContentModerationStatus::PENDING])->save();

        $html = $this->threadPage($thread);

        $this->assertSame(2, substr_count($html, 'data-post-delete-button'));
        $this->assertSame(1, substr_count($html, 'data-thread-delete-open'));

        $this->actingAs($this->moderator())
            ->post(route('posts.moderate', $posts[0]), ['action' => 'delete', 'reason' => 'Spam'])
            ->assertRedirect();

        $this->assertTrue($posts[0]->fresh()->is_deleted);
    }

    public function test_deleting_the_only_post_by_itself_is_refused(): void
    {
        [$thread, $posts] = $this->thread(posts: 1);

        $this->actingAs($this->moderator())
            ->post(route('posts.moderate', $posts[0]), ['action' => 'delete', 'reason' => 'Spam'])
            ->assertRedirect()
            ->assertSessionHas('thread_status', __('forum.errors.only_post_delete_thread'));

        $this->assertFalse($posts[0]->fresh()->is_deleted);
    }

    public function test_bulk_deleting_every_remaining_post_is_refused(): void
    {
        [$thread, $posts] = $this->thread(posts: 3);

        $this->actingAs($this->moderator())
            ->postJson(route('posts.moderate-bulk', $thread), ['action' => 'delete', 'post_ids' => [$posts[0]->id, $posts[1]->id, $posts[2]->id]])
            ->assertStatus(422)
            ->assertJson(['message' => __('forum.errors.only_post_delete_thread')]);

        $this->assertSame(0, Post::query()->where('is_deleted', true)->count());
    }

    private function threadPage(Thread $thread): string
    {
        return (string) $this->actingAs($this->moderator())->get(route('threads.show', $thread))->assertOk()->getContent();
    }

    /**
     * @return array{Thread, list<Post>}
     */
    private function thread(int $posts): array
    {
        $group = ForumGroup::query()->create(['name' => 'General', 'slug' => 'general', 'is_active' => true]);
        $forum = Forum::query()->create([
            'forum_group_id' => $group->id,
            'name' => 'Support',
            'slug' => 'support',
            'visibility' => ForumVisibility::PUBLIC,
            'posting_policy' => ForumPostingPolicy::REGISTERED,
            'is_read_only' => false,
            'is_active' => true,
        ]);
        $author = User::factory()->create();
        $thread = Thread::query()->create([
            'forum_id' => $forum->id,
            'author_id' => $author->id,
            'title' => 'Test',
            'slug' => 'test-'.Str::random(6),
            'moderation_status' => ContentModerationStatus::APPROVED,
        ]);
        $made = [];

        for ($number = 1; $number <= $posts; $number++) {
            $made[] = Post::query()->create([
                'thread_id' => $thread->id,
                'author_id' => $author->id,
                'body' => "Post {$number}",
                'moderation_status' => ContentModerationStatus::APPROVED,
            ]);
        }

        return [$thread, $made];
    }

    private function moderator(): User
    {
        $moderator = User::factory()->create();
        $this->makeForumModerator($moderator);
        $this->grantCanonicalOperatorEntitlements($moderator, 'forum_moderator');

        return $moderator;
    }
}
