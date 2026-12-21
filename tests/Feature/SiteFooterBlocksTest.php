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

    public function test_a_newsletter_block_of_another_type_is_drawn_in_its_section(): void
    {
        CmsBlock::query()->updateOrCreate(['slug' => 'footer_newsletter'], [
            'type' => 'image',
            'name' => null,
            'sort_order' => 0,
            'data' => ['url' => 'https://example.test/box.webp', 'alt' => 'Boxed Zen Cart', 'size' => 'small', 'align' => 'center'],
            'is_reusable' => true,
            'is_published' => true,
        ]);

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('alt="Boxed Zen Cart"', false)
            ->assertSee('https://example.test/box.webp', false);
    }

    public function test_a_github_block_of_another_type_is_drawn_in_its_section(): void
    {
        CmsBlock::query()->updateOrCreate(['slug' => 'footer_github'], [
            'type' => 'image',
            'name' => null,
            'sort_order' => 0,
            'data' => ['url' => 'https://example.test/gh.webp', 'alt' => 'Github mark'],
            'is_reusable' => true,
            'is_published' => true,
        ]);

        $this->get(route('about'))->assertOk()->assertSee('alt="Github mark"', false);
    }

    public function test_the_stylesheet_keeps_the_utility_classes_only_the_footer_blocks_use(): void
    {
        // The blocks' HTML lives in the database, so the build finds these classes only in the safelist.
        $css = (string) file_get_contents(resource_path('css/app.css'));

        foreach (['xl:col-span-4', 'max-w-[420px]', 'max-w-[620px]', 'w-[148px]', 'h-auto'] as $class) {
            $this->assertStringContainsString($class, $css, "The footer block class {$class} is not in the stylesheet safelist");
        }
    }

    public function test_the_eyebrow_is_the_usual_line_until_a_block_replaces_it(): void
    {
        $this->get(route('about'))->assertOk()->assertSee('<p class="ui-eyebrow">Built for Independent Commerce</p>', false);

        $this->footerBlock('footer_eyebrow', '<p>Our shop &amp; yours</p>');

        $this->get(route('about'))->assertOk()->assertSee('<p class="ui-eyebrow">Our shop &amp; yours</p>', false);
    }

    public function test_an_image_in_a_footer_slot_takes_a_narrow_column(): void
    {
        CmsBlock::query()->updateOrCreate(['slug' => 'footer_newsletter'], [
            'type' => 'image',
            'name' => null,
            'sort_order' => 0,
            'data' => ['url' => 'https://example.test/logo.webp', 'alt' => 'Logo'],
            'is_reusable' => true,
            'is_published' => true,
        ]);

        $this->get(route('about'))->assertOk()->assertSee('<section class="site-footer-compact">', false);
    }

    public function test_footer_images_have_no_border(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/^\.site-footer figure img \{\s*border: 0;/m', $css);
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
