<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * #46: the stylesheet's reset draws headings at body size, so every level a Raw HTML block can hold
 * needs its own rule. The h1 matches the page heading's size and weight.
 */
class CmsRawHtmlHeadingStyleTest extends TestCase
{
    public function test_raw_html_headings_have_their_own_styles(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/\.cms-rich-content h1 \{\s*@apply [^;]*\btext-3xl\b[^;]*\bfont-black\b/', $css);

        // The h2 sits a step below it, at every screen width.
        $this->assertMatchesRegularExpression('/\.cms-rich-content h2 \{\s*@apply [^;]*\btext-xl\b[^;]*\bsm:text-2xl\b/', $css);

        $this->assertMatchesRegularExpression('/\.cms-rich-content h3 \{\s*@apply [^;]*\btext-lg\b[^;]*\bsm:text-xl\b/', $css);
        $this->assertMatchesRegularExpression('/\.cms-rich-content h4 \{\s*@apply [^;]*\btext-base\b[^;]*\bsm:text-lg\b/', $css);

        foreach (['h2', 'h3', 'h4'] as $heading) {
            $this->assertStringContainsString(".cms-rich-content {$heading} {", $css);
        }
    }
}
