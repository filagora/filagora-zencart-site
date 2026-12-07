<?php

namespace Tests\Feature;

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
        $page = CmsPage::query()->create([
            'slug' => 'block-page',
            'title' => 'Block page',
            'status' => CmsPageStatus::PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);
        $page->blocks()->create(['type' => $type, 'sort_order' => 10, 'data' => $data]);

        return (string) $this->get('/pages/block-page')->assertOk()->getContent();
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
