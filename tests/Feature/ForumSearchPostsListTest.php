<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Exceptions\SearchTooBroad;
use Filagora\Forums\Models\ForumGroup;
use Filagora\Forums\Search\ForumSearch;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Post;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/** Planning site #178: the forum search can list the matching posts, newest first, instead of the threads. */
class ForumSearchPostsListTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    protected function setUp(): void
    {
        parent::setUp();

        // FULLTEXT cannot see rows inside a test transaction, so the database answers with LIKE here.
        config(['filagora-forums.search.fulltext' => false]);
    }

    private function forum(string $name, ForumVisibility $visibility = ForumVisibility::PUBLIC): Forum
    {
        $group = ForumGroup::query()->firstOrCreate(['slug' => 'main'], ['name' => 'Main', 'is_active' => true]);

        return Forum::query()->create(['forum_group_id' => $group->id, 'name' => $name, 'slug' => str($name)->slug()->toString(), 'is_active' => true, 'visibility' => $visibility]);
    }

    private function makePost(Forum $forum, string $threadTitle, string $body, string $at): Post
    {
        $author = User::factory()->create();
        $thread = Thread::query()->create(['forum_id' => $forum->id, 'author_id' => $author->id, 'title' => $threadTitle, 'slug' => str($threadTitle)->slug()->toString().'-'.uniqid()]);
        $post = Post::query()->create(['thread_id' => $thread->id, 'author_id' => $author->id, 'body' => $body]);
        Post::query()->whereKey($post->id)->update(['created_at' => $at]);

        return $post->refresh();
    }

    public function test_the_posts_choice_lists_each_matching_post_newest_first_with_a_link_to_it(): void
    {
        $forum = $this->forum('Modules');
        $old = $this->makePost($forum, 'Old thread', 'The ot_gv total is wrong', '2019-05-01 10:00:00');
        $new = $this->makePost($forum, 'Newer thread', 'Fixed the ot_gv rounding', '2024-02-01 10:00:00');
        $this->makePost($forum, 'Unrelated', 'Nothing to see', '2025-01-01 10:00:00');

        $html = (string) $this->get(route('forums.search', ['in' => 'all', 'q' => 'ot_gv', 'show' => 'posts']))->assertOk()->getContent();

        $this->assertStringContainsString('#post-'.$new->id, $html);
        $this->assertStringContainsString('#post-'.$old->id, $html);
        $this->assertLessThan(strpos($html, '#post-'.$old->id), strpos($html, '#post-'.$new->id));
        $this->assertStringNotContainsString('Nothing to see', $html);
        $this->assertStringContainsString('<mark', $html);
    }

    public function test_without_a_choice_the_search_lists_posts_and_offers_the_threads(): void
    {
        $forum = $this->forum('Modules');
        $post = $this->makePost($forum, 'Thread about ot_gv', 'The ot_gv total is wrong', '2024-02-01 10:00:00');

        $html = (string) $this->get(route('forums.search', ['in' => 'all', 'q' => 'ot_gv']))->assertOk()->getContent();

        $this->assertStringContainsString('#post-'.$post->id, $html);
        $this->assertStringContainsString('show=threads', $html);
    }

    public function test_the_threads_choice_still_lists_threads(): void
    {
        $forum = $this->forum('Modules');
        $post = $this->makePost($forum, 'Thread about ot_gv', 'The ot_gv total is wrong', '2024-02-01 10:00:00');

        $html = (string) $this->get(route('forums.search', ['in' => 'all', 'q' => 'ot_gv', 'show' => 'threads']))->assertOk()->getContent();

        $this->assertStringContainsString(route('threads.show', $post->thread_id), $html);
        $this->assertStringNotContainsString('#post-'.$post->id, $html);
        $this->assertStringContainsString('name="show" value="threads"', $html);
    }

    public function test_a_forum_scoped_search_also_opens_on_posts(): void
    {
        $one = $this->forum('One');
        $post = $this->makePost($one, 'A thread', 'shared phrase here', '2024-01-01 10:00:00');

        $html = (string) $this->get(route('forums.search', ['in' => 'forum:'.$one->id, 'q' => 'shared phrase']))->assertOk()->getContent();

        $this->assertStringContainsString('#post-'.$post->id, $html);
    }

    public function test_a_forum_scoped_search_lists_only_that_forums_posts(): void
    {
        $one = $this->forum('One');
        $two = $this->forum('Two');
        $inOne = $this->makePost($one, 'In one', 'shared phrase here', '2024-01-01 10:00:00');
        $inTwo = $this->makePost($two, 'In two', 'shared phrase here', '2024-02-01 10:00:00');

        $html = (string) $this->get(route('forums.search', ['in' => 'forum:'.$one->id, 'q' => 'shared phrase', 'show' => 'posts']))->assertOk()->getContent();

        $this->assertStringContainsString('#post-'.$inOne->id, $html);
        $this->assertStringNotContainsString('#post-'.$inTwo->id, $html);
    }

    public function test_the_posts_list_never_shows_a_forum_the_viewer_cannot_read(): void
    {
        $this->makePost($this->forum('Staff only', ForumVisibility::STAFF_ONLY), 'Hidden', 'secret phrase text', '2024-01-01 10:00:00');

        $html = (string) $this->get(route('forums.search', ['in' => 'all', 'q' => 'secret phrase', 'show' => 'posts']))->assertOk()->getContent();

        $this->assertStringNotContainsString('Hidden', $html);
        $this->assertStringContainsString('No posts match', $html);
    }

    public function test_a_new_search_from_the_posts_list_stays_on_posts(): void
    {
        $this->makePost($this->forum('Modules'), 'A thread', 'needle text', '2024-01-01 10:00:00');

        $html = (string) $this->get(route('forums.search', ['in' => 'all', 'q' => 'needle']))->assertOk()->getContent();

        $this->assertStringNotContainsString('name="show"', $html);
    }

    /** The package gives up on a search that runs too long; the visitor is told, not shown a 500. */
    public function test_a_posts_search_that_matches_too_much_says_so_and_offers_the_threads(): void
    {
        $this->mock(ForumSearch::class)->shouldReceive('postsAcross')->once()->andThrow(new SearchTooBroad);

        $html = (string) $this->get(route('forums.search', ['in' => 'all', 'q' => 'cart']))->assertOk()->getContent();

        $this->assertStringContainsString(__('forum.search.too_broad'), $html);
        $this->assertStringContainsString('show=threads', $html);
        $this->assertStringNotContainsString(__('forum.search.prompt'), $html);
    }
}
