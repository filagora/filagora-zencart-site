<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * The site-wide search sits behind the magnifying glass in the header, for everyone.
 */
class SearchIconToggleTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    private const CLOSED_PANEL = '/<div\s+id="desktop-search-panel"[^>]*\shidden[\s>]/';

    public function test_guests_get_the_icon_and_the_search_bar_starts_closed(): void
    {
        $html = (string) $this->get('/')->assertOk()->assertSee('data-search-toggle-trigger', false)->getContent();

        $this->assertMatchesRegularExpression(self::CLOSED_PANEL, $html);
    }

    public function test_a_member_who_never_chose_the_icon_gets_it_too(): void
    {
        $user = User::factory()->create(['search_icon_enabled' => false]);

        $html = (string) $this->actingAs($user)->get('/')->assertOk()->assertSee('data-search-toggle-trigger', false)->getContent();

        $this->assertMatchesRegularExpression(self::CLOSED_PANEL, $html);
    }

    public function test_the_icon_leads_to_the_search_page_without_javascript(): void
    {
        $html = (string) $this->get('/')->getContent();

        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('search.index'), '#').'"[^>]*data-search-toggle-trigger#', $html);
    }

    public function test_the_search_page_keeps_the_search_bar_open(): void
    {
        $html = (string) $this->get(route('search.index', ['q' => 'cart']))->assertOk()->getContent();

        $this->assertStringContainsString('data-search-toggle-keep-open', $html);
        $this->assertDoesNotMatchRegularExpression(self::CLOSED_PANEL, $html);
    }

    public function test_profile_settings_no_longer_offer_the_choice(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile?tab=settings')
            ->assertOk()
            ->assertDontSee('Header Search Icon')
            ->assertDontSee('search_icon_enabled', false);
    }
}
