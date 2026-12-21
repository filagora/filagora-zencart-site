<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every page keeps a boxed first block 10px below the header (planning site #87).
 */
class CmsBlockSpacingTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_width_pages_wrap_each_block_in_the_shared_spacing(): void
    {
        foreach (['/', '/services', '/donate', '/compare', '/about'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="cms-blocks"', false)
                ->assertSee('class="cms-block', false);
        }
    }

    public function test_boxed_blocks_start_ten_pixels_below_the_header_and_bands_touch(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertDoesNotMatchRegularExpression('/^\.cms-blocks \{[^}]*(row-gap|padding-top)/m', $css);
        $this->assertMatchesRegularExpression('/^\.cms-blocks > \.cms-block:first-child:not\(:has\(\.cms-block-pad, \[data-home-reveal\]\)\) \{\s*padding-top: 10px;/m', $css);
        $this->assertMatchesRegularExpression('/^\.cms-page-shell:has\(> \.cms-page-frame\) \{\s*padding-top: 10px;/m', $css);
    }
}
