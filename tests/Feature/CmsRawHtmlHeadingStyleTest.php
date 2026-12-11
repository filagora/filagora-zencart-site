<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * #46, #74: a heading looks the same wherever it is typed. Raw HTML and markdown share one scale, the
 * one the block headings (x-cms.headings) use: h1 4xl/5xl black, h2 4xl black (the Link Grid's), h3 xl, h4 lg.
 */
class CmsRawHtmlHeadingStyleTest extends TestCase
{
    public function test_raw_html_and_markdown_headings_share_one_scale(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));
        $both = ':is(.cms-rich-content, .cms-markdown)';

        $this->assertMatchesRegularExpression('/'.preg_quote($both, '/').' h1 \{\s*@apply [^;]*\btext-4xl\b[^;]*\bfont-black\b[^;]*\bsm:text-5xl\b/', $css);
        $this->assertMatchesRegularExpression('/'.preg_quote($both, '/').' h2 \{\s*@apply [^;]*\btext-4xl\b[^;]*\bfont-black\b/', $css);
        $this->assertMatchesRegularExpression('/'.preg_quote($both, '/').' h3 \{\s*@apply [^;]*\btext-xl\b[^;]*\bfont-bold\b/', $css);
        $this->assertMatchesRegularExpression('/'.preg_quote($both, '/').' h4 \{\s*@apply [^;]*\btext-lg\b[^;]*\bfont-bold\b/', $css);
        $this->assertStringContainsString("{$both} :is(h1, h2, h3, h4) {", $css);

        // No second, competing size for the same heading.
        $this->assertDoesNotMatchRegularExpression('/\.cms-(rich-content|markdown) h[1-4] \{[^}]*\btext-(lg|xl|2xl|3xl)\b/', $css);
    }
}
