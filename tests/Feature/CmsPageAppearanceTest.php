<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CmsPageAppearanceSupport;
use Filagora\Cms\Contracts\PageAppearanceSupport;
use Filagora\Cms\Contracts\PageLayoutSupport;
use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsPage;
use Filagora\Cms\Services\PageDrafts;
use Filagora\Entitlements\Models\UserEntitlementGrant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

class CmsPageAppearanceTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    private const MODIFIERS = ['cms-page-frame--bg-white', 'cms-page-frame--bg-none', 'cms-page-frame--border-none'];

    /**
     * @return array<string, array{0: string, 1: string}> the page's slug, and the address that shows it
     */
    public static function framedPages(): array
    {
        return [
            'standard page' => ['appearance-page', '/pages/appearance-page'],
            'privacy' => ['privacy', '/privacy'],
        ];
    }

    private function framedPage(string $slug, array $appearance = []): CmsPage
    {
        $page = CmsPage::query()->updateOrCreate(['slug' => $slug], array_merge([
            'custom_route' => $slug === 'privacy' ? '/privacy' : null,
            'title' => 'Appearance '.$slug,
            'status' => CmsPageStatus::PUBLISHED,
            'published_at' => now()->subMinute(),
        ], $appearance));

        $page->blocks()->create(['type' => 'raw_html', 'sort_order' => 10, 'data' => ['html' => '<p>Block text</p>']]);

        return $page;
    }

    /**
     * The class attribute of the framed content area.
     */
    private function frameClasses(string $html): string
    {
        $this->assertSame(1, preg_match('/<div class="(cms-page-frame[^"]*)"/', $html, $match), 'the framed content area is missing');

        return $match[1];
    }

    #[DataProvider('framedPages')]
    public function test_a_page_with_no_choices_looks_as_it_always_did(string $slug, string $address): void
    {
        $this->framedPage($slug);

        $html = (string) $this->get($address)->assertOk()->getContent();

        $this->assertSame('cms-page-frame', trim($this->frameClasses($html)));
    }

    #[DataProvider('framedPages')]
    public function test_each_choice_is_drawn_on_the_live_page(string $slug, string $address): void
    {
        $page = $this->framedPage($slug);

        foreach ([
            [['background_style' => 'white'], 'cms-page-frame cms-page-frame--bg-white'],
            [['background_style' => 'none'], 'cms-page-frame cms-page-frame--bg-none'],
            [['background_style' => null, 'border_style' => 'none'], 'cms-page-frame cms-page-frame--border-none'],
            [['background_style' => 'white', 'border_style' => 'none'], 'cms-page-frame cms-page-frame--bg-white cms-page-frame--border-none'],
        ] as [$choices, $expected]) {
            $page->update($choices);

            $this->assertSame($expected, trim($this->frameClasses((string) $this->get($address)->assertOk()->getContent())));
        }
    }

    #[DataProvider('framedPages')]
    public function test_a_value_the_site_does_not_know_draws_the_normal_look(string $slug, string $address): void
    {
        $this->framedPage($slug, ['background_style' => 'neon', 'border_style' => 'dashed']);

        $html = (string) $this->get($address)->assertOk()->getContent();

        $this->assertSame('cms-page-frame', trim($this->frameClasses($html)));
    }

    #[DataProvider('framedPages')]
    public function test_the_preview_draws_the_staged_choices_and_the_live_page_does_not(string $slug, string $address): void
    {
        $page = $this->framedPage($slug, ['background_style' => 'white']);
        app(PageDrafts::class)->saveDraftFields($page, ['background_style' => 'none', 'border_style' => 'none']);
        $this->actingAs($this->staff());

        $preview = (string) $this->get(route('cms.pages.preview', $page))->assertOk()->getContent();
        $live = (string) $this->get($address)->assertOk()->getContent();

        $this->assertSame('cms-page-frame cms-page-frame--bg-none cms-page-frame--border-none', trim($this->frameClasses($preview)));
        $this->assertSame('cms-page-frame cms-page-frame--bg-white', trim($this->frameClasses($live)));
    }

    public function test_the_draft_keeps_the_choices_a_page_had_before_they_were_staged(): void
    {
        $page = $this->framedPage('appearance-page', ['background_style' => 'white', 'border_style' => 'none']);
        app(PageDrafts::class)->saveDraftFields($page, ['title' => 'Retitled']);
        $this->actingAs($this->staff());

        $preview = (string) $this->get(route('cms.pages.preview', $page))->assertOk()->getContent();

        $this->assertSame('cms-page-frame cms-page-frame--bg-white cms-page-frame--border-none', trim($this->frameClasses($preview)));
    }

    public function test_templated_pages_ignore_the_choices(): void
    {
        CmsPage::query()->where('slug', 'about')->update(['background_style' => 'white', 'border_style' => 'none']);

        $html = (string) $this->get('/about')->assertOk()->assertViewIs('cms.templates.about')->getContent();

        foreach (self::MODIFIERS as $modifier) {
            $this->assertStringNotContainsString($modifier, $html);
        }
    }

    public function test_only_the_standard_page_and_privacy_offer_the_choices(): void
    {
        $support = app(PageAppearanceSupport::class);

        $this->assertInstanceOf(CmsPageAppearanceSupport::class, $support);

        foreach ([
            'a new page with no slug yet' => [null, null, true],
            'a standard page' => ['faq', null, true],
            'a standard page on its own route' => ['faq', '/help/faq', true],
            'privacy by slug' => ['privacy', null, true],
            'privacy by route' => ['anything', '/privacy', true],
            'home' => ['home', '/', false],
            'about' => ['about', null, false],
            'about by route' => ['x', '/about', false],
            'compare' => ['compare', null, false],
            'download' => ['download', null, false],
            'services' => ['services', null, false],
            'a service page' => ['payment', '/services/payment-processing', false],
            'donate' => ['x', '/donate', false],
        ] as $name => [$slug, $route, $expected]) {
            $this->assertSame($expected, $support->supportsAppearance($slug, $route), $name);
        }
    }

    public function test_a_page_set_to_the_framed_layout_is_framed_at_an_address_that_has_its_own_template(): void
    {
        foreach (['/download' => 'download', '/about' => 'about', '/donate' => 'donate'] as $route => $slug) {
            $page = $this->framedPage($slug, ['custom_route' => $route, 'layout_style' => 'framed']);

            $html = (string) $this->get($route)->assertOk()->assertViewIs('cms.page')->getContent();

            $this->assertStringContainsString('cms-page-frame', $html, $route);
            $page->update(['layout_style' => null]);
            $this->get($route)->assertOk()->assertViewIs('cms.templates.'.$slug);
        }
    }

    public function test_a_framed_page_draws_the_background_and_border_choices(): void
    {
        $this->framedPage('download', ['custom_route' => '/download', 'layout_style' => 'framed', 'background_style' => 'white', 'border_style' => 'none']);

        $html = (string) $this->get('/download')->assertOk()->getContent();

        $this->assertSame('cms-page-frame cms-page-frame--bg-white cms-page-frame--border-none', trim($this->frameClasses($html)));
    }

    public function test_the_site_offers_the_page_layout_choice_and_keeps_it_out_of_the_api(): void
    {
        $this->assertTrue(app(PageLayoutSupport::class)->offersLayoutChoice());

        $page = $this->framedPage('appearance-page', ['layout_style' => 'framed']);

        $this->getJson('/api/cms/pages/'.$page->slug)->assertOk()->assertJsonMissingPath('data.layout_style');
    }

    private function staff(): User
    {
        Cache::flush();
        $user = User::factory()->create(['email_verified_at' => now()]);

        foreach (['operator.dashboard.access', 'operator.cms.manage'] as $key) {
            UserEntitlementGrant::query()->create(['user_id' => $user->id, 'entitlement_key' => $key, 'grant_type' => 'manual', 'starts_at' => now()->subMinute()]);
        }

        return $user;
    }
}
