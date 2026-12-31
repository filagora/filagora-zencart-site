<?php

namespace Tests\Feature;

use Filagora\Cms\Enums\CmsPageStatus;
use Filagora\Cms\Models\CmsPage;
use Filagora\Compliance\Models\CookieConsentGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsSitePages;
use Tests\TestCase;

/**
 * Findings from WAVE and WebYes runs on the live site (planning #94).
 */
class AccessibilityChecksTest extends TestCase
{
    use RefreshDatabase, SeedsSitePages;

    public function test_the_skip_link_is_not_hidden_by_making_it_transparent(): void
    {
        // A checker reads text at opacity 0 as invisible text on the page and reports a contrast error.
        $html = $this->get('/about')->assertOk()->getContent();

        preg_match('#<a href="\#main-content"[^>]*>#', $html, $tag);

        $this->assertNotEmpty($tag, 'The skip link is on the page');
        $this->assertStringNotContainsString('opacity', $tag[0]);
        $this->assertStringNotContainsString('style=', $tag[0]);

        $css = (string) file_get_contents(resource_path('css/app.css'));
        preg_match('#\.skip-link\s*\{[^}]*\}#', $css, $rule);
        $this->assertDoesNotMatchRegularExpression('#opacity\\s*:#', $rule[0] ?? '');
    }

    public function test_each_cookie_group_checkbox_has_a_name(): void
    {
        foreach ([['essential', true], ['analytics', false]] as $order => [$key, $required]) {
            CookieConsentGroup::query()->create(['group_key' => $key, 'label' => ucfirst($key), 'is_required' => $required, 'default_enabled' => $required, 'is_enabled' => true, 'sort_order' => $order]);
        }

        $html = $this->get('/about')->assertOk()->getContent();

        foreach (['essential', 'analytics'] as $key) {
            $this->assertMatchesRegularExpression('#<input[^>]*id="cookie-group-'.$key.'"[^>]*aria-labelledby="cookie-group-label-'.$key.'"#s', $html);
            $this->assertStringContainsString('id="cookie-group-label-'.$key.'"', $html);
        }
    }

    public function test_the_testimonial_role_and_stars_are_dark_enough_to_read(): void
    {
        $page = CmsPage::query()->create(['slug' => 'testimonial-contrast', 'title' => 'Testimonials', 'status' => CmsPageStatus::PUBLISHED, 'published_at' => now()->subMinute()]);
        $page->blocks()->create(['type' => 'testimonial_slider', 'sort_order' => 10, 'data' => ['items' => [['name' => 'Ada', 'role' => 'Engineer', 'quote' => 'Q', 'stars' => 5]]]]);

        $html = $this->get('/pages/testimonial-contrast')->assertOk()->getContent();

        // On the grey card #6b7280 is 4.3 to 1 and #d99a1c about 2 to 1; the minimums are 4.5 and 3.
        $this->assertStringContainsString('Engineer', $html);
        $this->assertStringNotContainsString('#6b7280', $this->between($html, 'data-testimonial-card', '</article>'));
        $this->assertStringNotContainsString('#d99a1c', $this->between($html, 'data-testimonial-card', '</article>'));
        // The default card is #F2F2F2: #b45309 is only 4.49 to 1 on it, #9a3b02 is about 6 to 1.
        $this->assertStringNotContainsString('#b45309', $this->between($html, 'data-testimonial-card', '</article>'));
        $this->assertStringContainsString('text-[#9a3b02]" data-testimonial-stars', $html);
    }

    public function test_links_in_raw_html_blocks_are_dark_enough_to_read(): void
    {
        // The old colour, --color-site-brand-dark (#c95d00), is 3.7 to 1 on white; the minimum is 4.5.
        $css = (string) file_get_contents(resource_path('css/app.css'));

        preg_match('#\.cms-rich-content a:not\([^{]*\)\s*\{[^}]*\}#', $css, $rule);

        $this->assertNotEmpty($rule, 'The rule for links in rich content exists');
        $declarations = (string) preg_replace('#/\*.*?\*/#s', '', $rule[0]);
        $this->assertStringContainsString('color: var(--color-site-brand-text-dark);', $declarations);
        $this->assertStringNotContainsString('--color-site-brand-dark', $declarations);
    }

    public function test_the_testimonial_track_contains_the_screen_reader_text_of_off_screen_cards(): void
    {
        $page = CmsPage::query()->create(['slug' => 'testimonial-overflow', 'title' => 'Testimonials', 'status' => CmsPageStatus::PUBLISHED, 'published_at' => now()->subMinute()]);
        $page->blocks()->create(['type' => 'testimonial_slider', 'sort_order' => 10, 'data' => ['items' => [['name' => 'Ada', 'role' => 'Engineer', 'quote' => 'Q', 'stars' => 5]]]]);

        $html = $this->get('/pages/testimonial-overflow')->assertOk()->getContent();

        // The "5 out of 5 stars" text is sr-only (position: absolute). With no positioned ancestor it escapes the
        // scrolling track and, in the cards that are off screen, makes the whole page wider than the window.
        $this->assertStringContainsString('sr-only', $html);
        $this->assertMatchesRegularExpression('/<div class="[^"]*\brelative\b[^"]*overflow-x-auto[^"]*" data-testimonial-track|<div class="[^"]*overflow-x-auto[^"]*\brelative\b[^"]*" data-testimonial-track/', $html);
    }

    private function between(string $html, string $from, string $to): string
    {
        $start = (int) strpos($html, $from);

        return substr($html, $start, (int) strpos($html, $to, $start) - $start);
    }

    public function test_notification_and_message_text_is_not_pale_grey(): void
    {
        // #8a94a0 is 3.1 to 1 on white and 2.6 to 1 on the grey rows; WAVE flags it as very low contrast.
        foreach ([
            'partials/site_header.blade.php' => 'diffForHumans',
            'notifications/index.blade.php' => 'diffForHumans',
            'messages/index.blade.php' => 'private_messages.actio',
        ] as $view => $marker) {
            $lines = array_filter(
                explode("\n", (string) file_get_contents(resource_path('views/'.$view))),
                fn (string $line): bool => str_contains($line, $marker) && str_contains($line, '<span'),
            );

            $this->assertNotEmpty($lines, $view);

            foreach ($lines as $line) {
                $this->assertStringNotContainsString('#8a94a0', $line, $view);
            }
        }
    }
}
