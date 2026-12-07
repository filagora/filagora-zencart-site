<?php

namespace Tests\Feature;

use App\Models\User;
use Filagora\Forums\Enums\ContentModerationStatus;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\ForumGroup;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Models\PluginType;
use Filagora\ZenCart\Models\Forum;
use Filagora\ZenCart\Models\Plugin;
use Filagora\ZenCart\Models\Post;
use Filagora\ZenCart\Models\Thread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * #33: a member's profile only redirects a guest to sign in, so a guest gets the name as text and
 * crawlers find no link to follow. Signed-in members keep the links.
 */
class GuestMemberNamesTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    private const PROFILE_LINK = '#href="[^"]*/members/\d+#';

    public function test_guests_see_member_names_without_profile_links(): void
    {
        foreach ($this->pagesNamingMembers() as $page => [$url, $name]) {
            $html = (string) $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString($name, $html, "{$page} should still name the member.");
            $this->assertDoesNotMatchRegularExpression(self::PROFILE_LINK, $html, "{$page} links a guest to a profile.");
        }
    }

    public function test_signed_in_members_keep_the_profile_links(): void
    {
        $pages = $this->pagesNamingMembers();
        $this->actingAs(User::factory()->create());

        foreach ($pages as $page => [$url]) {
            $this->assertMatchesRegularExpression(self::PROFILE_LINK, (string) $this->get($url)->assertOk()->getContent(), "{$page} lost its profile links.");
        }
    }

    /**
     * @return array<string, array{string, string}> page => [url, a name the page shows]
     */
    private function pagesNamingMembers(): array
    {
        $author = User::factory()->create(['username' => 'thread_starter']);
        User::factory()->create(['username' => 'mentioned_person']);

        $group = ForumGroup::query()->create(['name' => 'General', 'slug' => 'general', 'is_active' => true]);
        $forum = Forum::query()->create([
            'forum_group_id' => $group->id,
            'name' => 'Open Forum',
            'slug' => 'open-forum',
            'visibility' => ForumVisibility::PUBLIC,
            'is_active' => true,
        ]);
        $thread = Thread::query()->create([
            'forum_id' => $forum->id,
            'author_id' => $author->id,
            'title' => 'A needle in the haystack',
            'slug' => 'a-needle-in-the-haystack',
            'moderation_status' => ContentModerationStatus::APPROVED,
            'last_post_at' => now(),
            'last_post_author_id' => $author->id,
        ]);
        Post::query()->create([
            'thread_id' => $thread->id,
            'author_id' => $author->id,
            'body' => 'Thanks @mentioned_person for the help.',
            'moderation_status' => ContentModerationStatus::APPROVED,
        ]);

        $type = PluginType::query()->create(['name' => 'Tools', 'slug' => 'tools', 'is_active' => true, 'position' => 1]);
        $plugin = Plugin::query()->create([
            'name' => 'Name Check Plugin',
            'slug' => 'name-check-plugin',
            'plugin_type_id' => $type->id,
            'owner_id' => $author->id,
            'status' => PluginStatus::ACTIVE->value,
        ]);

        return [
            'forum index' => [route('forums.index'), 'thread_starter'],
            'forum' => [route('forums.show', $forum), 'thread_starter'],
            'thread, with a mention' => [route('threads.show', $thread), '@mentioned_person'],
            'plugin' => [route('plugins.show', $plugin), 'thread_starter'],
        ];
    }
}
