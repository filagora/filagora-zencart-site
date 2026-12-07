<?php

namespace Tests\Feature;

use App\Http\Controllers\ForumController;
use App\Models\User;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Enums\ForumPostingPolicy;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\ForumGroup;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Post;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * Page 1 of a thread is described by its opening words. Later pages are described by where they
 * are, so that no two pages of a thread share a description.
 */
class ThreadPageDescriptionTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_page_one_keeps_the_opening_words(): void
    {
        $thread = $this->thread('Checkout stops');

        $this->assertSame('The checkout stops at step two.', $this->description(route('threads.show', $thread)));
    }

    public function test_later_pages_are_described_by_section_forum_title_and_page(): void
    {
        $thread = $this->thread('Checkout &amp; payment stops');

        $this->assertSame(
            'Zen Cart forum | Using Zen Cart | Payment Modules | Checkout &amp; payment stops | Page 2',
            $this->description(route('threads.show', ['thread' => $thread, 'page' => 2])),
        );
    }

    public function test_a_long_title_is_shortened_so_the_page_number_survives(): void
    {
        $thread = $this->thread(str_repeat('Payment module failure ', 8));

        $description = $this->description(route('threads.show', ['thread' => $thread, 'page' => 2]));

        $this->assertLessThanOrEqual(160, mb_strlen($description));
        $this->assertStringEndsWith('... | Page 2', $description);
    }

    private function description(string $url): string
    {
        $html = (string) $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<meta name="description" content="([^"]*)"#', $html, $found));

        return $found[1];
    }

    private function thread(string $title): Thread
    {
        $group = ForumGroup::query()->create(['name' => 'Using Zen Cart', 'slug' => 'using', 'is_active' => true]);
        $forum = Forum::query()->create([
            'forum_group_id' => $group->id,
            'name' => 'Payment Modules',
            'slug' => 'payment',
            'visibility' => ForumVisibility::PUBLIC,
            'posting_policy' => ForumPostingPolicy::REGISTERED,
            'is_read_only' => false,
            'is_active' => true,
        ]);
        $author = User::factory()->create();
        $thread = Thread::query()->create([
            'forum_id' => $forum->id,
            'author_id' => $author->id,
            'title' => $title,
            'slug' => 'a-thread',
            'moderation_status' => ContentModerationStatus::APPROVED,
        ]);

        foreach (range(1, ForumController::THREAD_POSTS_PER_PAGE + 1) as $number) {
            Post::query()->create([
                'thread_id' => $thread->id,
                'author_id' => $author->id,
                'body' => $number === 1 ? 'The checkout stops at step two.' : "Reply {$number}",
                'moderation_status' => ContentModerationStatus::APPROVED,
            ]);
        }

        return $thread;
    }
}
