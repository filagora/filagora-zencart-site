<?php

namespace Tests\Feature;

use App\Support\BlockLinks;
use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsBlockDisplayFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_second_button_is_readable_on_the_warm_call_to_action_band(): void
    {
        $html = $this->pageWithBlock('cta_band', ['theme' => 'warm', 'secondary_label' => 'More info', 'secondary_url' => '/about']);

        $this->assertStringContainsString('class="ui-btn-secondary">More info</a>', $html);
    }

    public function test_the_second_button_stays_light_on_the_dark_call_to_action_band(): void
    {
        $html = $this->pageWithBlock('cta_band', ['theme' => 'dark', 'secondary_label' => 'More info', 'secondary_url' => '/about']);

        $this->assertStringContainsString('class="ui-btn-secondary ui-btn-secondary-on-dark">More info</a>', $html);
    }

    public function test_the_buttons_of_the_icon_callout_and_split_info_panel_use_the_icon_the_editor_chose(): void
    {
        $callout = ['cta_label' => 'Ask', 'cta_url' => '/ask'];
        $split = ['cta_label' => 'Go', 'cta_url' => '/go'];

        // Saved before the box existed: the icon the button always had.
        $this->assertStringContainsString('<i class="fa-solid fa-comments ml-2"></i>', $this->pageWithBlock('icon_callout', $callout));
        $this->assertStringContainsString('<i class="fa-solid fa-arrow-right-long ml-2"></i>', $this->pageWithBlock('split_info_panel', $split));

        // Another icon chosen, and the box cleared for none.
        $this->assertStringContainsString('<i class="fa-solid fa-star ml-2"></i>', $this->pageWithBlock('icon_callout', $callout + ['cta_icon_class' => 'fa-solid fa-star']));
        $this->assertStringNotContainsString('<i class="fa-solid fa-comments ml-2"></i>', $this->pageWithBlock('icon_callout', $callout + ['cta_icon_class' => '']));
        $this->assertStringNotContainsString('<i class="fa-solid fa-arrow-right-long ml-2"></i>', $this->pageWithBlock('split_info_panel', $split + ['cta_icon_class' => '']));
    }

    public function test_the_icon_callout_card_has_a_subtle_border_so_it_shows_on_a_white_background(): void
    {
        $html = $this->pageWithBlock('icon_callout', ['title' => 'Hi', 'background' => 'white']);

        $this->assertStringContainsString('rounded-2xl border border-black/10 shadow-lg', $html);
    }

    public function test_a_block_link_to_another_site_opens_in_a_new_window_and_one_to_this_site_does_not(): void
    {
        $html = $this->pageWithBlock('home_compare_section', [
            'ownership_cta_label' => 'About us',
            'ownership_cta_url' => '/about',
            'requirements_cta_label' => 'View Full Server Requirements',
            'requirements_cta_url' => 'https://docs.zen-cart.com/user/first_steps/server_requirements/',
        ]);

        $this->assertMatchesRegularExpression('#<a href="https://docs\.zen-cart\.com/user/first_steps/server_requirements/" target="_blank" rel="noopener noreferrer" class="ui-btn-primary#', $html);
        $this->assertMatchesRegularExpression('#<a href="/about" class="ui-btn-primary#', $html);
    }

    public function test_the_rule_for_where_a_block_link_opens(): void
    {
        config(['app.url' => 'https://www.zen-cart.com']);

        foreach (['https://docs.zen-cart.com/x', 'http://example.org', '//example.org/a', 'HTTPS://Example.org'] as $external) {
            $this->assertSame(' target="_blank" rel="noopener noreferrer"', BlockLinks::attributes($external), $external);
        }

        foreach (['/about', 'about', '#top', 'mailto:a@example.org', '', null, 'https://www.zen-cart.com/plugins', 'https://zen-cart.com/plugins', 'javascript:alert(1)'] as $own) {
            $this->assertSame('', BlockLinks::attributes($own), (string) $own);
        }
    }

    public function test_the_icon_boxes_in_the_icon_card_grid_keep_their_size_beside_a_long_title(): void
    {
        $html = $this->pageWithBlock('icon_card_grid', ['items' => [
            ['title' => 'Compatible Hosting and Service Providers with a very long title', 'body' => 'One', 'icon_class' => 'fa-solid fa-server'],
            ['title' => 'Short', 'body' => 'Two', 'icon_class' => 'fa-solid fa-briefcase'],
        ]]);

        $this->assertSame(2, preg_match_all('#<span class="[^"]*\bh-\[70px\] w-\[70px\][^"]*\bshrink-0\b#', $html));
    }

    public function test_the_paypal_box_heading_sits_top_left_and_only_the_button_is_centred(): void
    {
        $html = $this->pageWithBlock('donation_method', [
            'provider' => 'paypal',
            'card_heading' => 'Donate to Zen Cart',
            'donate_button_id' => 'ABC123',
            'amounts' => [],
        ]);

        $this->assertStringNotContainsString('text-center', $this->between($html, 'lg:items-start', 'Donate to Zen Cart'));
        $this->assertMatchesRegularExpression('#Donate to Zen Cart</p>\s*<div class="flex flex-1 flex-col items-center justify-center mt-4">\s*<div id="paypal-donate-button-#', $html);
    }

    public function test_the_download_heading_is_the_pages_main_heading(): void
    {
        $html = $this->pageWithBlock('promo_hero', ['title' => 'A great choice']);

        $this->assertMatchesRegularExpression('#<h1[^>]*>A great choice</h1>#', $html);
    }

    public function test_a_promo_hero_without_a_title_prints_no_empty_heading(): void
    {
        $html = $this->pageWithBlock('promo_hero', ['body' => 'Copy only']);

        $this->assertDoesNotMatchRegularExpression('#<h[12][^>]*>\s*</h[12]>#', $html);
    }

    public function test_the_promo_hero_heading_is_the_size_of_other_block_headings(): void
    {
        $html = $this->pageWithBlock('promo_hero', ['title' => 'A great choice']);

        $this->assertMatchesRegularExpression('#<h1 class="[^"]*\btext-4xl font-black sm:text-5xl\b[^"]*"[^>]*>A great choice</h1>#', $html);
    }

    public function test_the_promo_hero_shows_the_picture_chosen_for_it(): void
    {
        $html = $this->pageWithBlock('promo_hero', ['title' => 'A great choice', 'image_url' => 'https://example.test/chosen.png', 'image_alt' => 'A chosen picture']);

        $this->assertMatchesRegularExpression('#<img src="https://example\.test/chosen\.png" alt="A chosen picture"[^>]*>#', $html);
    }

    public function test_the_promo_hero_picture_has_rounded_corners_and_a_gutter_from_the_text(): void
    {
        $html = $this->pageWithBlock('promo_hero', ['title' => 'A great choice', 'image_url' => 'https://example.test/chosen.png']);

        $this->assertMatchesRegularExpression('#<img src="https://example\.test/chosen\.png"[^>]*class="[^"]*\brounded-2xl\b#', $html);
        $this->assertMatchesRegularExpression('#<div class="grid grid-cols-1 gap-y-10 [^"]*\blg:gap-x-12\b#', $html);
    }

    public function test_the_promo_hero_parts_are_evenly_spaced(): void
    {
        $html = $this->pageWithBlock('promo_hero', [
            'title' => 'A great choice',
            'meta_value' => 'abc123',
            'secondary_link_label' => 'Older versions',
            'secondary_link_url' => '/older',
        ]);

        $this->assertStringContainsString('<div class="flex flex-col items-start gap-5">', $html);
        $this->assertDoesNotMatchRegularExpression('#<p class="mt-[35]">#', $this->between($html, 'A great choice', 'Older versions'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function pageWithBlock(string $type, array $data): string
    {
        // A test may draw several pages, so each gets its own address.
        static $count = 0;
        $slug = 'block-page'.(++$count);

        $page = CmsPage::query()->create([
            'slug' => $slug,
            'title' => 'Block page',
            'status' => CmsPageStatus::PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);
        $page->blocks()->create(['type' => $type, 'sort_order' => 10, 'data' => $data]);

        return (string) $this->get('/pages/'.$slug)->assertOk()->getContent();
    }

    private function between(string $html, string $from, string $to): string
    {
        $start = strpos($html, $from);
        $this->assertNotFalse($start, "Missing: {$from}");
        $end = strpos($html, $to, $start);
        $this->assertNotFalse($end, "Missing: {$to}");

        return substr($html, $start, $end - $start);
    }
}
