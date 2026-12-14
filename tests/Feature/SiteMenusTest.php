<?php

namespace Tests\Feature;

use Filagora\Cms\Models\CmsNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * A new site starts with the menus the live site has (a migration in the profile creates them), so
 * the header is not empty.
 */
class SiteMenusTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_a_new_site_has_the_five_menus(): void
    {
        $this->assertSame(
            ['footer_legal', 'footer_useful', 'forum_header', 'header', 'user_menu'],
            CmsNavigation::query()->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_the_header_shows_the_top_menu_with_the_documentation_links_to_this_sites_docs(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Community Help')
            ->assertSee('Plugins')
            ->assertSee('Services')
            ->assertSee('Donate')
            ->assertSee('https://docs.zen-cart.com/user', false)
            ->assertSee('https://docs.zen-cart.com/dev', false);
    }

    /**
     * A `<details>` menu is opened by the browser and by the header script at once, and browsers
     * differ in how those two meet (planning #77), so the script alone owns a dropdown.
     */
    public function test_a_header_dropdown_is_a_button_that_controls_its_hidden_panel(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/<details[^>]*data-docs-menu/', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*aria-expanded="false"[^>]*aria-controls="(docs-menu-\d+)"[^>]*data-docs-menu-trigger[^>]*>\s*Community Help/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*id="docs-menu-\d+"[^>]*hidden[^>]*data-docs-menu-panel/', $html);
    }

    /**
     * Safari does not focus a clicked link: focus goes to the nearest focusable ancestor, `<main>`,
     * which holds the header. A menu that closes on that loses the link before the click lands
     * (planning #77).
     */
    public function test_focus_moving_to_something_around_a_header_menu_does_not_close_it(): void
    {
        $script = (string) file_get_contents(resource_path('js/modules/site-header.js'));

        $this->assertStringContainsString('menu.contains(target) || target.contains(menu)', $script);
        $this->assertSame(3, substr_count($script, 'focusStaysWith(event.target,') - 1);
    }

    public function test_the_footer_shows_its_menus_and_blocks(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Cookie Policy');
    }

    public function test_the_footer_headings_are_the_ones_the_live_site_shows(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Useful Links', 'Legal', 'Newsletter']);
    }

    public function test_a_new_site_has_the_footer_headings_set_on_their_menus(): void
    {
        $this->assertSame('Useful Links', CmsNavigation::query()->where('name', 'footer_useful')->value('title'));
        $this->assertSame('Legal', CmsNavigation::query()->where('name', 'footer_legal')->value('title'));
    }

    public function test_staff_can_rename_a_footer_heading_on_its_menu(): void
    {
        CmsNavigation::query()->where('name', 'footer_legal')->update(['title' => 'Policies']);
        Cache::flush();

        $this->get('/')
            ->assertOk()
            ->assertSee('Policies')
            ->assertDontSee('>Legal<', false);
    }

    public function test_a_footer_menu_with_no_heading_keeps_the_templates_own(): void
    {
        CmsNavigation::query()->where('name', 'footer_legal')->update(['title' => null]);
        Cache::flush();

        $this->get('/')->assertOk()->assertSee('Legal');
    }
}
