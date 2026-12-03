<?php

namespace Tests\Feature;

use Filagora\Cms\Models\CmsBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The footer's Github and Newsletter sections come from two reusable blocks and from nothing else:
 * removing, unpublishing or emptying a block removes its section, because staff cannot tell a
 * built-in fallback from their own content.
 */
class SiteFooterBlocksTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeded_footer_blocks_draw_both_sections(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Click here to subscribe', false)
            ->assertSee('Zen Cart is in constant development', false);
    }

    public function test_a_published_newsletter_block_is_the_footers_newsletter_section(): void
    {
        $this->footerBlock('footer_newsletter', '<section><h3>Newsletter</h3><p>Our own words</p></section>');

        $this->get(route('about'))->assertOk()->assertSee('Our own words', false);
    }

    public function test_a_missing_newsletter_block_leaves_no_newsletter_section(): void
    {
        CmsBlock::query()->where('slug', 'footer_newsletter')->delete();

        $this->get(route('about'))
            ->assertOk()
            ->assertDontSee('Click here to subscribe', false)
            ->assertDontSee('approximately every 2 months', false);
    }

    public function test_an_unpublished_newsletter_block_leaves_no_newsletter_section(): void
    {
        $this->footerBlock('footer_newsletter', '<section><p>Hidden words</p></section>', published: false);

        $this->get(route('about'))
            ->assertOk()
            ->assertDontSee('Hidden words', false)
            ->assertDontSee('Click here to subscribe', false);
    }

    public function test_an_empty_newsletter_block_leaves_no_newsletter_section(): void
    {
        $this->footerBlock('footer_newsletter', '');

        $this->get(route('about'))->assertOk()->assertDontSee('Click here to subscribe', false);
    }

    public function test_a_missing_github_block_leaves_no_github_section(): void
    {
        CmsBlock::query()->where('slug', 'footer_github')->delete();

        $this->get(route('about'))
            ->assertOk()
            ->assertDontSee('Zen Cart is in constant development', false);
    }

    public function test_a_published_github_block_is_the_footers_github_section(): void
    {
        $this->footerBlock('footer_github', '<section><h3>Github</h3><p>Find us on Github</p></section>');

        $this->get(route('about'))->assertOk()->assertSee('Find us on Github', false);
    }

    private function footerBlock(string $slug, string $html, bool $published = true): void
    {
        CmsBlock::query()->updateOrCreate(['slug' => $slug], [
            'type' => 'raw_html',
            'name' => $slug,
            'sort_order' => 0,
            'data' => ['html' => $html],
            'is_reusable' => true,
            'is_published' => $published,
        ]);
    }
}
