<?php

namespace Tests\Feature;

use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsPageHeadingTest extends TestCase
{
    use RefreshDatabase;

    private function page(array $attributes = []): CmsPage
    {
        $page = CmsPage::query()->create($attributes + [
            'slug' => 'heading-page',
            'title' => 'Label for editors',
            'status' => CmsPageStatus::PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);
        $page->blocks()->create(['type' => 'raw_html', 'sort_order' => 10, 'data' => ['html' => '<p>Block text</p>']]);

        return $page;
    }

    public function test_the_heading_is_the_page_h1_and_the_label_is_not_shown_on_the_page(): void
    {
        $this->page(['page_heading' => 'Welcome heading']);

        $html = (string) $this->get('/pages/heading-page')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Welcome heading</h1>', $html);
        $this->assertStringNotContainsString('Label for editors</h1>', $html);
    }

    public function test_a_blank_heading_draws_no_h1(): void
    {
        $this->page(['page_heading' => null]);

        $html = (string) $this->get('/pages/heading-page')->assertOk()->getContent();

        $this->assertStringNotContainsString('<h1', $html);
    }

    public function test_the_tab_title_prefers_the_seo_title_then_the_heading_then_the_label(): void
    {
        $page = $this->page(['page_heading' => 'Welcome heading', 'seo_title' => 'Search title']);
        $this->get('/pages/heading-page')->assertSee('<title>Search title', false);

        $page->update(['seo_title' => null]);
        $this->get('/pages/heading-page')->assertSee('<title>Welcome heading', false);

        $page->update(['page_heading' => null]);
        $this->get('/pages/heading-page')->assertSee('<title>Label for editors', false);
    }
}
