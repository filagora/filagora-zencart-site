<?php

namespace Tests\Feature;

use App\Support\LegacyTextDecoder;
use Filagora\Forums\Enums\ForumPostingPolicy;
use Filagora\Forums\Enums\ForumVisibility;
use Filagora\Forums\Models\ForumGroup;
use Filagora\ZenCart\Models\Forum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * Forum and group descriptions keep the old forum's HTML, held to an allow-list.
 */
class ForumDescriptionTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    /**
     * @return array<string, array{string}>
     */
    public static function markupOutsideTheList(): array
    {
        return [
            'event attribute' => ['<img src="x" onload="x()">'],
            'another link scheme' => ['<a href="javascript:x()">link</a>'],
            'another link scheme, as entities' => ['&lt;a href="javascript:x()"&gt;link&lt;/a&gt;'],
            'script' => ['<script>x()</script>'],
            'frame' => ['<iframe src="https://example.org/"></iframe>'],
            'vector image' => ['<svg><circle r="1"/></svg>'],
            'form' => ['<form action="https://example.org/"><input name="field"></form>'],
            'style sheet' => ['<style>body{display:none}</style>'],
        ];
    }

    #[DataProvider('markupOutsideTheList')]
    public function test_only_allowed_markup_is_shown(string $description): void
    {
        $html = LegacyTextDecoder::renderDescription($description);

        $this->assertDoesNotMatchRegularExpression('/<[^>]*(\bon\w+\s*=|javascript:)|<(script|iframe|svg|form|input|style)\b/i', $html);
    }

    public function test_the_old_forums_formatting_and_links_are_kept(): void
    {
        $html = LegacyTextDecoder::renderDescription(
            'Support &amp; help<br /><b>Read</b> <font color="red">this</font> <a href="https://docs.zen-cart.com/">guide</a>, '
            .'<a href="/forums">forums</a> or <a href="mailto:team@example.org">write</a> <span style="font-size: x-large" class="big">now</span>'
        );

        foreach (['Support &amp; help<br />', '<b>Read</b>', '<font color="red">this</font>', 'href="https://docs.zen-cart.com/"', 'href="/forums"', 'href="mailto:team&#64;example.org"', '<span>now</span>'] as $kept) {
            $this->assertStringContainsString($kept, $html);
        }
    }

    public function test_a_long_description_is_not_cut_short(): void
    {
        $this->assertStringEndsWith('the end', LegacyTextDecoder::renderDescription(str_repeat('word ', 6000).'the end'));
    }

    public function test_the_forum_pages_show_a_description_through_the_allow_list(): void
    {
        $group = ForumGroup::query()->create(['name' => 'General', 'slug' => 'general', 'is_active' => true, 'description' => '<iframe src="https://example.org/group-frame"></iframe>']);
        $forum = Forum::query()->create([
            'forum_group_id' => $group->id,
            'name' => 'Support',
            'slug' => 'support',
            'description' => '<a href="javascript:forum()">link</a>',
            'visibility' => ForumVisibility::PUBLIC,
            'posting_policy' => ForumPostingPolicy::REGISTERED,
            'is_read_only' => false,
            'is_active' => true,
        ]);

        $this->get(route('forums.index'))->assertOk()
            ->assertDontSee('example.org/group-frame', false)
            ->assertDontSee('javascript:forum()', false);

        $this->get(route('forums.show', $forum))->assertOk()->assertDontSee('javascript:forum()', false);
    }
}
