<?php

namespace Tests\Feature;

use App\Forum\PostLinks;
use App\Models\User;
use App\Notifications\ThreadDigestNotification;
use App\Notifications\ThreadUpdatedNotification;
use App\Services\ForumModerationService;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Enums\DeliveryMode;
use Filagora\Forums\Models\ForumGroup;
use Filagora\Forums\Models\ThreadSubscriptionDigestItem;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Post;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A thread page lists its posts by date. A merge or a move brings in posts whose ids are higher than
 * those of later posts, so a link must count a post's page by date too.
 */
class PostLinkPageTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private Thread $thread;

    /** The post with the highest id and the oldest date: first on page 1. */
    private Post $movedIn;

    /** The 20th post made here: the moved-in post pushes it to page 2. */
    private Post $pushedOver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->create(['email_verified_at' => now()]);
        $group = ForumGroup::query()->create(['name' => 'Main', 'slug' => 'main', 'is_active' => true]);
        $forum = Forum::query()->create(['forum_group_id' => $group->id, 'name' => 'General', 'slug' => 'general', 'is_active' => true]);
        $this->thread = Thread::query()->create(['forum_id' => $forum->id, 'author_id' => $this->author->id, 'title' => 'A thread', 'slug' => 'a-thread']);

        foreach (range(1, 20) as $minute) {
            $this->pushedOver = $this->postAt(100 - $minute);
        }

        $this->movedIn = $this->postAt(200);
    }

    public function test_a_post_link_opens_the_page_that_lists_the_post(): void
    {
        $links = app(PostLinks::class);

        $this->assertOpensOnPage(1, $links->urlFor($this->thread, $this->movedIn), $this->movedIn);
        $this->assertOpensOnPage(2, $links->urlFor($this->thread, $this->pushedOver), $this->pushedOver);
    }

    public function test_posts_made_in_the_same_second_are_split_between_pages_by_id(): void
    {
        $this->emptyThread();
        $this->postsAt(range(100, 82));
        [$last, $next] = $this->postsAt([50, 50]);

        $links = app(PostLinks::class);

        $this->assertOpensOnPage(1, $links->urlFor($this->thread, $last), $last);
        $this->assertOpensOnPage(2, $links->urlFor($this->thread, $next), $next);
        $this->assertOpensOnPage(1, $this->queueLink($last), $last);
        $this->assertOpensOnPage(2, $this->queueLink($next), $next);
    }

    public function test_posts_with_no_date_are_listed_first_and_in_id_order(): void
    {
        $this->emptyThread();
        $dated = $this->postsAt(range(100, 82));
        $undated = $this->postsAt([1, 2]);

        foreach ($undated as $post) {
            $post->forceFill(['created_at' => null])->saveQuietly();
        }

        $links = app(PostLinks::class);

        $this->assertSame(1, $links->page($this->thread, $undated[0]));
        $this->assertSame(1, $links->page($this->thread, $undated[1]));
        // Two undated posts ahead of the 19th dated one make it the 21st.
        $this->assertSame(2, $links->page($this->thread, $dated[18]));
        $this->assertStringContainsString('page=2', $this->queueLink($dated[18]));
        $this->assertStringNotContainsString('page=', $this->queueLink($undated[1]));
    }

    public function test_an_undated_post_counts_only_the_undated_posts_ahead_of_it(): void
    {
        $this->emptyThread();
        $undated = $this->postsAt(range(21, 1));

        foreach ($undated as $post) {
            $post->forceFill(['created_at' => null])->saveQuietly();
        }

        $this->assertSame(1, app(PostLinks::class)->page($this->thread, $undated[19]));
        $this->assertSame(2, app(PostLinks::class)->page($this->thread, $undated[20]));
    }

    public function test_the_moderation_queue_link_opens_the_page_that_lists_the_post(): void
    {
        $this->assertOpensOnPage(1, $this->queueLink($this->movedIn), $this->movedIn);
        $this->assertOpensOnPage(2, $this->queueLink($this->pushedOver), $this->pushedOver);
    }

    public function test_a_reply_returns_to_its_page_when_earlier_posts_were_deleted(): void
    {
        Post::query()->where('thread_id', $this->thread->id)->update(['is_deleted' => true]);

        $location = $this->actingAs($this->author)
            ->post(route('threads.reply', $this->thread), ['body' => 'My reply'])
            ->assertRedirect()
            ->headers->get('Location');

        $reply = Post::query()->orderByDesc('id')->firstOrFail();

        $this->assertOpensOnPage(1, (string) $location, $reply);
    }

    public function test_staff_return_to_their_reply_on_a_page_that_counts_others_pending_posts(): void
    {
        Post::query()->where('thread_id', $this->thread->id)->update(['moderation_status' => ContentModerationStatus::PENDING->value]);

        $staff = User::factory()->create(['email_verified_at' => now()]);

        foreach (['operator.dashboard.access', 'operator.forum.moderate'] as $key) {
            UserEntitlementGrant::query()->create(['user_id' => $staff->id, 'entitlement_key' => $key, 'grant_type' => 'manual', 'starts_at' => now()->subMinute()]);
        }

        $location = $this->replyAs($staff);

        $this->assertOpensOnPage(2, $location, Post::query()->orderByDesc('id')->firstOrFail());
    }

    /** A resubmitted reply is sent back to the first one, which posts moved in since now sit ahead of. */
    public function test_a_resubmitted_reply_returns_to_its_page_after_posts_were_moved_in(): void
    {
        $this->emptyThread();
        $this->replyAs($this->author);
        $reply = Post::query()->orderByDesc('id')->firstOrFail();
        $this->postsAt(range(100, 81));

        $this->assertOpensOnPage(2, $this->replyAs($this->author), $reply);
    }

    private function replyAs(User $user): string
    {
        return (string) $this->actingAs($user)
            ->post(route('threads.reply', $this->thread), ['body' => 'My reply'])
            ->assertRedirect()
            ->headers->get('Location');
    }

    public function test_the_reply_mail_links_to_the_page_that_lists_the_reply(): void
    {
        $mail = (new ThreadUpdatedNotification($this->thread, $this->pushedOver))->toMail($this->author);

        $this->assertOpensOnPage(2, $mail->viewData['threadUrl'], $this->pushedOver);
    }

    public function test_the_digest_links_to_the_page_that_lists_the_reply(): void
    {
        $item = new ThreadSubscriptionDigestItem(['thread_id' => $this->thread->getKey(), 'post_id' => $this->pushedOver->getKey()]);

        $mail = (new ThreadDigestNotification(DeliveryMode::DAILY, [$item]))->toMail($this->author);

        $this->assertOpensOnPage(2, $mail->viewData['items'][0]['url'], $this->pushedOver);
    }

    private function emptyThread(): void
    {
        Post::query()->where('thread_id', $this->thread->id)->delete();
    }

    /**
     * @param  list<int>  $minutesAgo
     * @return list<Post>
     */
    private function postsAt(array $minutesAgo): array
    {
        return array_map(fn (int $minutes): Post => $this->postAt($minutes), $minutesAgo);
    }

    private function queueLink(Post $post): string
    {
        return app(ForumModerationService::class)->postShowUrl($post->fresh());
    }

    private function postAt(int $minutesAgo): Post
    {
        $post = Post::query()->create(['thread_id' => $this->thread->id, 'author_id' => $this->author->id, 'body' => 'A reply']);
        $post->forceFill(['created_at' => now()->startOfHour()->subMinutes($minutesAgo)])->saveQuietly();

        return $post;
    }

    private function assertOpensOnPage(int $page, string $url, Post $post): void
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame($page, (int) ($query['page'] ?? 1), $url);
        $this->assertStringEndsWith('#post-'.$post->getKey(), $url);
        $this->get(strstr($url, '#', true))->assertOk()->assertSee('id="post-'.$post->getKey().'"', false);
    }
}
