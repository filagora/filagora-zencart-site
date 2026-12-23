<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Forums\Enums\ForumPostingPolicy;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\ForumGroup;
use Filagora\ZenCart\Models\Forum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * The Start New Thread page has the forum search bar (the quick-link buttons come with it from the forum header menu), like the other forum
 * pages (planning site #90; #106 had taken the search out).
 */
class NewThreadPageSearchBarTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_the_start_new_thread_page_has_the_forum_search_bar(): void
    {
        $forum = $this->openForum();

        $this->actingAs(User::factory()->create())
            ->get(route('threads.create.form', $forum))
            ->assertOk()
            ->assertSee('Start New Thread')
            ->assertSee('data-forum-search-bar', false);
    }

    public function test_the_forum_page_still_has_its_search_bar(): void
    {
        $forum = $this->openForum();

        $this->actingAs(User::factory()->create())
            ->get(route('forums.show', $forum))
            ->assertOk()
            ->assertSee('data-forum-search-bar', false);
    }

    private function openForum(): Forum
    {
        $group = ForumGroup::query()->create([
            'name' => 'General',
            'slug' => 'general-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        return Forum::query()->create([
            'forum_group_id' => $group->id,
            'name' => 'Open Forum',
            'slug' => 'open-forum-'.Str::lower(Str::random(6)),
            'visibility' => ForumVisibility::REGISTERED,
            'posting_policy' => ForumPostingPolicy::REGISTERED,
            'is_read_only' => false,
            'show_when_empty' => true,
            'is_active' => true,
        ]);
    }
}
