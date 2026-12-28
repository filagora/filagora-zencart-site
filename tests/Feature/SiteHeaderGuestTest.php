<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * Kim's header and footer requests, planning #90 (2026-12-26).
 */
class SiteHeaderGuestTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_a_guest_gets_a_lock_login_button_beside_the_search_and_no_get_started_button(): void
    {
        $html = $this->get('/about')->assertOk()->getContent();
        $header = substr($html, (int) strpos($html, '<header'), (int) strpos($html, '</header>') - (int) strpos($html, '<header'));

        $this->assertStringNotContainsString('Get Started', $header);
        $this->assertMatchesRegularExpression('#data-search-toggle-trigger>.*?</a>\s*<a href="[^"]*auth=login[^"]*"[^>]*data-auth-modal-url="/login"[^>]*aria-label="Log in"[^>]*>.*?fa-solid fa-lock#s', $header);
    }

    public function test_a_signed_in_member_has_no_login_button(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/about')->assertOk()->getContent();
        $header = substr($html, (int) strpos($html, '<header'), (int) strpos($html, '</header>') - (int) strpos($html, '<header'));

        $this->assertStringNotContainsString('fa-lock', $header);
    }

    public function test_the_footer_is_pale_grey_with_a_white_bottom_strip_and_the_menu_hover_is_dark(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/^\.site-footer \{\s*background-color: #dddddd;/m', $css);
        $this->assertMatchesRegularExpression('/^\.site-footer \.site-footer-base \{\s*background-color: #ffffff;/m', $css);
        $this->assertMatchesRegularExpression('/\.site-header \.ui-nav-link:hover,\s*\.site-header \.ui-nav-link\.is-active \{\s*color: #6b2800;/', $css);
    }
}
