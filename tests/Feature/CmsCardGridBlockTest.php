<?php

namespace Tests\Feature;

use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsMediaAsset;
use Filagora\Cms\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsCardGridBlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_card_shows_its_image_with_the_librarys_alt_text(): void
    {
        $asset = CmsMediaAsset::query()->create([
            'disk' => 'public',
            'path' => 'cms/card.png',
            'filename' => 'card.png',
            'mime_type' => 'image/png',
            'size' => 10,
            'alt_text' => 'A card picture',
        ]);

        $html = $this->cardGridPage([
            ['title' => 'With image', 'image_asset_id' => $asset->id, 'image_url' => 'https://example.test/card.png', 'body' => 'Copy', 'url' => ''],
            ['title' => 'Without image', 'image_asset_id' => null, 'image_url' => '', 'body' => 'Copy', 'url' => ''],
        ]);

        $this->assertMatchesRegularExpression('#<img src="https://example\.test/card\.png"\s+alt="A card picture"[^>]*class="[^"]*\bobject-contain\b#', $html);
        $this->assertSame(1, substr_count($html, 'data-card-image'));
    }

    public function test_a_card_image_without_a_library_entry_is_still_shown(): void
    {
        $html = $this->cardGridPage([
            ['title' => 'Older card', 'image_url' => 'https://example.test/old.png', 'body' => '', 'url' => ''],
        ]);

        $this->assertMatchesRegularExpression('#<img src="https://example\.test/old\.png"\s+alt=""#', $html);
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     */
    private function cardGridPage(array $cards): string
    {
        $page = CmsPage::query()->create([
            'slug' => 'cards-page',
            'title' => 'Cards',
            'status' => CmsPageStatus::PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);
        $page->blocks()->create(['type' => 'card_grid', 'sort_order' => 10, 'data' => ['cards' => $cards]]);

        return (string) $this->get('/pages/cards-page')->assertOk()->getContent();
    }
}
