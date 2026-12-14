<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\Forum;
use Filagora\Forums\Models\ForumGroup;
use Filagora\Forums\Models\Post;
use Filagora\Forums\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The forum MCP endpoint as this site sets it up: its addresses, its stored titles and its maintenance switches. */
class ForumMcpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // The endpoint is registered at boot, or not at all.
        $_ENV['FILAGORA_MCP_ENABLED'] = $_SERVER['FILAGORA_MCP_ENABLED'] = 'true';

        parent::setUp();
    }

    protected function tearDown(): void
    {
        unset($_ENV['FILAGORA_MCP_ENABLED'], $_SERVER['FILAGORA_MCP_ENABLED']);

        parent::tearDown();
    }

    public function test_a_thread_is_found_and_read_with_links_to_its_pages(): void
    {
        $thread = $this->thread($this->forum(), 'Checkout error', 'The checkout fails.');

        for ($i = 2; $i <= 21; $i++) {
            $this->reply($thread, "reply number {$i}");
        }

        $found = $this->tool('search_threads', ['query' => 'checkout'])->json('result.structuredContent.threads.0');
        $this->assertSame(route('threads.show', $thread), $found['url']);

        $posts = Post::query()->where('thread_id', $thread->id)->orderBy('id')->get();
        $first = $this->tool('read_thread', ['thread_id' => $thread->id])->json('result.structuredContent.posts.0');
        $last = $this->tool('read_thread', ['thread_id' => $thread->id, 'page' => 2])->json('result.structuredContent.posts.0');

        $this->assertSame(route('threads.show', $thread).'#post-'.$posts[0]->id, $first['url']);
        $this->assertSame(route('threads.show', ['thread' => $thread, 'page' => 2]).'#post-'.$posts[20]->id, $last['url']);
    }

    public function test_a_post_link_follows_the_order_of_the_page(): void
    {
        $thread = $this->thread($this->forum(), 'Merged thread', 'First post.');

        for ($i = 2; $i <= 26; $i++) {
            $this->reply($thread, "reply number {$i}");
        }

        $posts = Post::query()->where('thread_id', $thread->id)->orderBy('id')->get();
        // A post moved in from another thread is older than its id says.
        $posts[25]->forceFill(['created_at' => $posts[0]->created_at->subDay()])->saveQuietly();
        // Neither of these takes a place on the page a stranger sees.
        $posts[1]->forceFill(['is_deleted' => true])->saveQuietly();
        $posts[2]->forceFill(['moderation_status' => ContentModerationStatus::PENDING])->saveQuietly();

        $first = $this->tool('read_thread', ['thread_id' => $thread->id])->json('result.structuredContent.posts.0');
        $lastOfPage = $this->tool('read_thread', ['thread_id' => $thread->id])->json('result.structuredContent.posts.19');
        $next = $this->tool('read_thread', ['thread_id' => $thread->id, 'page' => 2])->json('result.structuredContent.posts.0');

        $this->assertSame(route('threads.show', $thread).'#post-'.$posts[25]->id, $first['url']);
        // Twenty to a page: the moved post, the first, then the fourth to the twenty-first.
        $this->assertSame(route('threads.show', $thread).'#post-'.$posts[20]->id, $lastOfPage['url']);
        $this->assertSame(route('threads.show', ['thread' => $thread, 'page' => 2]).'#post-'.$posts[21]->id, $next['url']);
    }

    public function test_the_forums_are_listed_with_their_addresses_and_plain_names(): void
    {
        $forum = $this->forum('Tips &amp; tricks', description: '<p>Ask <b>here</b>, don\\\'t email.</p><p>Read the rules &amp; search first.</p>');

        $listed = $this->tool('list_forums')->json('result.structuredContent.forums.0');

        $this->assertSame(route('forums.show', $forum), $listed['url']);
        $this->assertSame('Tips & tricks', $listed['name']);
        $this->assertSame("Ask here, don't email. Read the rules & search first.", $listed['description']);
    }

    public function test_an_old_title_reads_as_its_page_shows_it(): void
    {
        $thread = $this->thread($this->forum(), 'Q &amp; A about the &quot;cart&quot;', 'Old [u]tagged[/u] post.');

        $read = $this->tool('read_thread', ['thread_id' => $thread->id]);

        $this->assertSame('Q & A about the "cart"', $read->json('result.structuredContent.thread.title'));
        $this->assertSame('Old tagged post.', $read->json('result.structuredContent.posts.0.text'));
    }

    public function test_a_forum_that_is_not_public_is_not_there(): void
    {
        $thread = $this->thread($this->forum('Staff', ForumVisibility::STAFF_ONLY), 'Secret plans', 'Nothing to see.');

        $this->assertSame('No such thread.', $this->tool('read_thread', ['thread_id' => $thread->id])->json('result.content.0.text'));
        $this->assertSame([], $this->tool('search_threads', ['query' => 'secret'])->json('result.structuredContent.threads'));
        $this->assertSame([], $this->tool('list_forums')->json('result.structuredContent.forums'));
    }

    public function test_frontend_maintenance_takes_the_endpoint_down(): void
    {
        config()->set('app.frontend_maintenance.enabled', true);
        config()->set('app.frontend_maintenance.allow_during_tests', true);
        config()->set('app.frontend_maintenance.allowed_ips', []);

        $this->callTool('list_forums', [])->assertStatus(503)->assertJson(['maintenance' => true]);
    }

    public function test_forum_maintenance_takes_the_endpoint_down(): void
    {
        config()->set('app.subsystem_maintenance.forums.enabled', true);
        config()->set('app.subsystem_maintenance.allow_during_tests', true);
        config()->set('app.frontend_maintenance.allowed_ips', []);

        $this->callTool('list_forums', [])->assertStatus(503)->assertJson(['subsystem' => 'forums']);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function callTool(string $tool, array $arguments): TestResponse
    {
        return $this->postJson('/mcp/forum', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $tool, 'arguments' => (object) $arguments],
        ]);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function tool(string $tool, array $arguments = []): TestResponse
    {
        return $this->callTool($tool, $arguments)->assertOk();
    }

    private function forum(string $name = 'General', ForumVisibility $visibility = ForumVisibility::PUBLIC, string $description = ''): Forum
    {
        $group = ForumGroup::query()->firstOrCreate(['slug' => 'main'], ['name' => 'Main', 'is_active' => true]);

        return Forum::query()->create([
            'forum_group_id' => $group->id, 'name' => $name, 'slug' => 'f-'.uniqid(),
            'visibility' => $visibility, 'is_active' => true, 'description' => $description,
        ]);
    }

    private function thread(Forum $forum, string $title, string $body): Thread
    {
        $author = User::factory()->create();
        $thread = Thread::query()->create(['forum_id' => $forum->id, 'author_id' => $author->id, 'title' => $title, 'slug' => 't-'.uniqid()]);
        Post::query()->create(['thread_id' => $thread->id, 'author_id' => $author->id, 'body' => $body]);

        return $thread->refresh();
    }

    private function reply(Thread $thread, string $body): void
    {
        Post::query()->create(['thread_id' => $thread->id, 'author_id' => $thread->author_id, 'body' => $body]);
    }
}
