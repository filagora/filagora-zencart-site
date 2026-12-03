<?php

namespace Tests\Feature;

use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsMediaAsset;
use Filagora\Cms\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Image block draws at the size and alignment its editor chose; a block saved before those choices
 * existed keeps the full width it always had.
 */
class CmsImageBlockTest extends TestCase
{
    use RefreshDatabase;

    private int $pages = 0;

    public function test_a_block_with_no_size_or_alignment_keeps_its_full_width(): void
    {
        $html = $this->render(['asset_id' => null, 'url' => 'https://cdn.example.test/old.png', 'alt' => 'Old', 'caption' => '']);

        $this->assertStringContainsString('<figure class="mt-4 w-full mr-auto">', $html);
        $this->assertStringContainsString('border-[#d8d1c8] w-full">', $html);
    }

    public function test_an_image_at_its_own_size_is_not_stretched_and_states_its_dimensions(): void
    {
        $asset = $this->asset(421, 500);

        $html = $this->render(['asset_id' => $asset->id, 'url' => '/storage/cms-media/pic.png', 'alt' => '', 'size' => 'natural', 'align' => 'center', 'caption' => '']);

        $this->assertStringContainsString('<figure class="mt-4 w-fit max-w-full mx-auto">', $html);
        $this->assertStringContainsString('width="421" height="500"', $html);
        $this->assertStringNotContainsString('border-[#d8d1c8] w-full', $html);
    }

    public function test_each_size_limits_the_width_and_each_alignment_places_the_image(): void
    {
        foreach (['small' => 'max-w-xs', 'medium' => 'max-w-lg', 'large' => 'max-w-3xl'] as $size => $class) {
            $this->assertStringContainsString("<figure class=\"mt-4 w-full {$class} ml-auto\">", $this->render(['url' => '/a.png', 'size' => $size, 'align' => 'right']));
        }

        $this->assertStringContainsString('mr-auto', $this->render(['url' => '/a.png', 'size' => 'small', 'align' => 'left']));
        $this->assertStringContainsString('mx-auto', $this->render(['url' => '/a.png', 'size' => 'small', 'align' => 'center']));
    }

    public function test_the_caption_follows_the_alignment(): void
    {
        $this->assertStringContainsString('text-center', $this->render(['url' => '/a.png', 'size' => 'natural', 'align' => 'center', 'caption' => 'Hello']));
        $this->assertStringContainsString('text-right', $this->render(['url' => '/a.png', 'size' => 'natural', 'align' => 'right', 'caption' => 'Hello']));
    }

    public function test_an_unknown_size_is_drawn_at_full_width(): void
    {
        $this->assertStringContainsString('<figure class="mt-4 w-full mr-auto">', $this->render(['url' => '/a.png', 'size' => 'huge', 'align' => 'sideways']));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(array $data): string
    {
        $page = CmsPage::query()->create([
            'slug' => 'image-block-'.++$this->pages,
            'title' => 'Image block',
            'status' => CmsPageStatus::PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);
        $page->blocks()->create(['type' => 'image', 'name' => '', 'sort_order' => 1, 'data' => $data]);

        return $this->get(route('cms.pages.show', $page->slug))->assertOk()->getContent();
    }

    private function asset(int $width, int $height): CmsMediaAsset
    {
        return CmsMediaAsset::query()->create([
            'disk' => 'public',
            'path' => 'cms-media/pic.png',
            'filename' => 'pic.png',
            'mime_type' => 'image/png',
            'meta' => ['width' => $width, 'height' => $height],
        ]);
    }
}
