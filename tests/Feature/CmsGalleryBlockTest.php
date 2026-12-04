<?php

namespace Tests\Feature;

use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsGalleryBlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_images_sit_in_equal_tiles_with_the_picture_fitted_inside(): void
    {
        $page = CmsPage::query()->create([
            'slug' => 'gallery-page',
            'title' => 'Gallery',
            'status' => CmsPageStatus::PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);
        $page->blocks()->create(['type' => 'gallery', 'sort_order' => 10, 'data' => ['items' => [
            ['url' => 'https://example.test/tall.png', 'alt' => 'Tall', 'caption' => 'First'],
            ['url' => 'https://example.test/wide.png', 'alt' => 'Wide', 'caption' => ''],
        ]]]);

        $html = (string) $this->get('/pages/gallery-page')->assertOk()->getContent();

        $this->assertSame(2, preg_match_all('#<img src="https://example\.test/(?:tall|wide)\.png"[^>]*class="[^"]*\baspect-\[4/3\][^"]*\bobject-contain\b#', $html));
        $this->assertStringContainsString('lg:grid-cols-3', $html);
        $this->assertStringNotContainsString('object-cover', $html);
    }
}
