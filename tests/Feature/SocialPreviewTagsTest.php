<?php

namespace Tests\Feature;

use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialPreviewTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_cms_page_shares_its_seo_title_and_description(): void
    {
        $this->page([
            'seo_title' => 'Tips & Tricks "for" stores',
            'seo_description' => 'Sell more & worry less.',
        ]);

        $this->get('/pages/social-card')->assertOk()
            ->assertSee('<title>Tips &amp; Tricks &quot;for&quot; stores</title>', false)
            ->assertSee('<meta property="og:title" content="Tips &amp; Tricks &quot;for&quot; stores">', false)
            ->assertSee('<meta property="og:description" content="Sell more &amp; worry less.">', false)
            ->assertSee('<meta property="og:url" content="'.url('/pages/social-card').'">', false);
    }

    public function test_a_cms_page_without_seo_fields_shares_its_title_and_excerpt(): void
    {
        $this->page(['title' => 'Plain title', 'excerpt' => 'The short version.']);

        $this->get('/pages/social-card')->assertOk()
            ->assertSee('<meta property="og:title" content="Plain title">', false)
            ->assertSee('<meta property="og:description" content="The short version.">', false);
    }

    public function test_pages_outside_the_cms_share_their_own_title_and_the_default_image(): void
    {
        $this->get(route('forums.index'))->assertOk()
            ->assertSee('<meta property="og:title" content="Join the Zen Cart community for help with your online store">', false)
            ->assertSee('<meta property="og:url" content="'.route('forums.index').'">', false)
            ->assertSee('<meta property="og:image" content="'.asset('assets/images/social-preview.jpg').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_the_default_image_has_the_size_the_tags_declare(): void
    {
        $size = getimagesize(public_path('assets/images/social-preview.jpg'));

        $this->assertSame([1200, 630, 'image/jpeg'], [$size[0], $size[1], $size['mime']]);
        $this->get(route('forums.index'))
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false);
    }

    /** @param array<string, mixed> $attributes */
    private function page(array $attributes): CmsPage
    {
        return CmsPage::query()->create($attributes + [
            'title' => 'Social card',
            'slug' => 'social-card',
            'status' => CmsPageStatus::PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);
    }
}
