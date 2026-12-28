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

    public function test_the_promo_hero_eyebrow_sits_above_the_heading_in_the_home_hero_style(): void
    {
        $html = $this->pageWithBlock('promo_hero', ['eyebrow' => 'New release', 'title' => 'A great choice']);

        $this->assertMatchesRegularExpression('#<p class="ui-eyebrow mb-2">New release</p>\s*<h1\b#', $html);
        $this->assertDoesNotMatchRegularExpression('#class="ui-eyebrow mb-2">[^<]*</p>\s*<h1\b#', $this->pageWithBlock('promo_hero', ['title' => 'A great choice']));
    }

    /**
     * The white frame sets one spacing for every block through this class, so a block that pads itself
     * has to carry it; a block that does not is padded by its wrapper instead.
     */
    public function test_blocks_that_pad_themselves_carry_the_class_the_frames_spacing_uses(): void
    {
        $text = ['title' => 'Heading', 'body' => 'Body copy.'];
        $blocks = [
            'about_hero' => $text,
            'accordion_list' => ['title' => 'Heading', 'items' => [['title' => 'One', 'points' => ['a']]]],
            'checklist_callout' => $text,
            'comparison_matrix' => ['title' => 'Heading', 'headers' => [['label' => 'F'], ['label' => 'Z']], 'rows' => [['feature' => 'Fee', 'values' => ['0']]]],
            'comparison_panel' => $text,
            'cta_band' => $text,
            'donation_hero' => $text,
            'icon_callout' => $text,
            'icon_card_grid' => ['title' => 'Heading', 'items' => [['title' => 'Card', 'body' => 'Body', 'icon_class' => 'fa-solid fa-heart']]],
            'link_grid' => ['title' => 'Heading', 'items' => [['title' => 'Link', 'url' => '/x']]],
            'logo_grid' => ['title' => 'Heading', 'items' => [['name' => 'Logo', 'image_url' => 'https://example.test/l.png']]],
            'promo_hero' => $text,
            'split_info_panel' => $text,
            'testimonial_slider' => ['title' => 'Heading', 'items' => [['name' => 'Ada', 'quote' => 'Q']]],
        ];

        foreach ($blocks as $type => $data) {
            $this->assertMatchesRegularExpression('#class="[^"]*\bcms-block-pad\b#', $this->pageWithBlock($type, $data), "{$type} lost its spacing class");
        }
    }

    public function test_the_testimonial_cards_come_in_a_different_order_each_time(): void
    {
        $names = array_map(fn (int $n): string => 'Person'.str_pad((string) $n, 2, '0', STR_PAD_LEFT), range(1, 10));
        $data = ['title' => 'Heading', 'items' => array_map(fn (string $name): array => ['name' => $name, 'quote' => 'Q'], $names)];

        $orders = [];
        for ($i = 0; $i < 5; $i++) {
            $html = $this->pageWithBlock('testimonial_slider', $data);
            preg_match_all('/Person\d\d/', $html, $found);
            $this->assertEqualsCanonicalizing($names, $found[0], 'Every card is still shown once');
            $orders[] = implode(',', $found[0]);
        }

        $this->assertGreaterThan(1, count(array_unique($orders)), 'The cards were in the same order every time');
    }

    public function test_home_feature_columns_cards_are_plain_when_the_background_is_white_or_none(): void
    {
        $data = ['title' => 'Why', 'left_items' => [['label' => 'One', 'body' => 'First']], 'right_items' => [['label' => 'Two', 'body' => 'Second']]];
        $cards = function (string $html): array {
            preg_match_all('#<ul class="([^"]*)" data-home-reveal data-home-delay="(?:120|200)">#', $html, $found);

            return $found[1];
        };

        // As is keeps the cream cards with their soft shadow.
        $asIs = $cards($this->pageWithBlock('home_feature_columns', $data));
        $this->assertCount(2, $asIs);
        $this->assertStringContainsString('ui-shell-panel', $asIs[0]);

        foreach (['white', 'none'] as $background) {
            $plain = $cards($this->pageWithBlock('home_feature_columns', $data + ['background' => $background]));

            $this->assertCount(2, $plain);
            foreach ($plain as $classes) {
                $this->assertStringNotContainsString('ui-shell-panel', $classes, "{$background}: no gradient or shadow");
                $this->assertStringContainsString('border-[#d8dce2]', $classes, "{$background}: a light grey border");
            }
        }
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

    public function test_the_hero_draws_its_background_image_under_a_dark_wash(): void
    {
        $html = $this->pageWithBlock('hero', ['title' => 'Big news', 'background_image_url' => 'https://example.test/bg.jpg']);

        $this->assertMatchesRegularExpression('#<section[^>]*style="[^"]*background-image:\s*url\(\'https://example\.test/bg\.jpg\'\)#', $html);
        $this->assertStringContainsString('bg-black/35', $html);
        $this->assertDoesNotMatchRegularExpression('#background-image#', $this->pageWithBlock('hero', ['title' => 'Plain']));
    }

    public function test_the_donation_and_services_eyebrows_are_plain_capitals_like_the_others(): void
    {
        foreach (['donation_hero', 'services_hero'] as $type) {
            $html = $this->pageWithBlock($type, ['eyebrow' => 'Support us', 'title' => 'Heading']);

            $this->assertMatchesRegularExpression('#<p class="ui-eyebrow[^"]*"[^>]*>\s*Support us\s*</p>#', $html, $type);
        }
    }

    public function test_the_donation_side_panel_keeps_its_old_wording_until_edited_and_then_follows_the_editor(): void
    {
        $old = $this->pageWithBlock('donation_hero', ['title' => 'Give', 'note' => 'A note']);

        $this->assertStringContainsString('Why It Matters', $old);
        $this->assertStringContainsString('fa-heart', $old);
        $this->assertStringContainsString('Community support, documentation, and core development all benefit directly.', $old);

        $edited = $this->pageWithBlock('donation_hero', ['title' => 'Give', 'note' => 'A note', 'aside_heading' => 'Our promise', 'aside_icon_class' => 'fa-solid fa-star', 'aside_text' => 'Every gift counts.']);

        $this->assertStringContainsString('Our promise', $edited);
        $this->assertStringContainsString('fa-star', $edited);
        $this->assertStringContainsString('Every gift counts.', $edited);
        $this->assertStringNotContainsString('Why It Matters', $edited);
        $this->assertStringNotContainsString('fa-heart', $edited);

        $blank = $this->pageWithBlock('donation_hero', ['title' => 'Give', 'note' => 'A note', 'aside_heading' => '', 'aside_icon_class' => '', 'aside_text' => '']);

        $this->assertStringNotContainsString('Why It Matters', $blank);
        $this->assertStringNotContainsString('fa-heart', $blank);
        $this->assertStringNotContainsString('Community support', $blank);
    }

    public function test_the_services_back_link_icon_is_the_editors_choice_on_either_side(): void
    {
        $data = ['title' => 'Services', 'back_label' => 'All services', 'back_url' => '/services'];

        $old = $this->pageWithBlock('services_hero', $data);
        $this->assertMatchesRegularExpression('#<i class="fa-solid fa-arrow-left[^"]*"[^>]*></i>\s*All services#', $old);

        $right = $this->pageWithBlock('services_hero', $data + ['back_icon_class' => 'fa-solid fa-arrow-right', 'back_icon_position' => 'right']);
        $this->assertMatchesRegularExpression('#All services\s*<i class="fa-solid fa-arrow-right[^"]*"#', $right);

        $none = $this->pageWithBlock('services_hero', $data + ['back_icon_class' => '']);
        $this->assertStringNotContainsString('<i ', $this->between($none, '<a href="/services"', '</a>'));
    }

    public function test_the_home_hero_shows_the_picture_chosen_for_it(): void
    {
        $html = $this->pageWithBlock('home_hero', ['title' => 'Welcome', 'image_url' => 'https://example.test/home.png', 'image_alt' => 'Our shop']);

        $this->assertMatchesRegularExpression('#<img\s+src="https://example\.test/home\.png"\s+alt="Our shop"#', $html);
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
