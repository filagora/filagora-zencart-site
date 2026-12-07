<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Forums\Enums\ForumPostingPolicy;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\ForumGroup;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

class ThreadTitleLimitTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_a_new_thread_title_may_be_70_characters(): void
    {
        $forum = $this->forum();
        $title = str_repeat('é', 70);

        $this->actingAs(User::factory()->create())
            ->post(route('threads.create', $forum), ['title' => $title, 'body' => 'Help please.'])
            ->assertSessionHasNoErrors();

        $this->assertSame($title, Thread::query()->sole()->title);
    }

    public function test_a_longer_new_thread_title_is_refused(): void
    {
        $forum = $this->forum();

        $this->actingAs(User::factory()->create())
            ->post(route('threads.create', $forum), ['title' => str_repeat('a', 71), 'body' => 'Help please.'])
            ->assertSessionHasErrors('title');

        $this->assertSame(0, Thread::query()->count());
    }

    public function test_the_new_thread_page_counts_the_characters(): void
    {
        $forum = $this->forum();

        $html = (string) $this->actingAs(User::factory()->create())
            ->get(route('threads.create.form', $forum))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('#<input[^>]*id="thread-title"[^>]*maxlength="70"[^>]*data-char-count="thread-title-count"#s', $html);
        $this->assertMatchesRegularExpression('#<p id="thread-title-count"[^>]*><span data-char-count-value>0</span> / 70 characters</p>#', $html);
    }

    private function forum(): Forum
    {
        $group = ForumGroup::query()->create(['name' => 'General', 'slug' => 'general', 'is_active' => true]);

        return Forum::query()->create([
            'forum_group_id' => $group->id,
            'name' => 'Support',
            'slug' => 'support',
            'visibility' => ForumVisibility::PUBLIC,
            'posting_policy' => ForumPostingPolicy::REGISTERED,
            'is_read_only' => false,
            'is_active' => true,
        ]);
    }
}
