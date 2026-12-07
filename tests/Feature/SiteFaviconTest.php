<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * #52: a second icon, an unrelated logo, was offered beside the site's own, and Safari sometimes
 * chose it.
 */
class SiteFaviconTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_pages_offer_only_the_sites_own_icons(): void
    {
        $html = (string) $this->get('/forums')->assertOk()->getContent();

        preg_match_all('#<link rel="(?:shortcut )?icon"[^>]*href="([^"]+)"#', $html, $matches);

        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $href) {
            $this->assertStringEndsWith('/favicon.ico', $href);
        }
        $this->assertFileDoesNotExist(public_path('assets/images/favicon.png'));
    }
}
