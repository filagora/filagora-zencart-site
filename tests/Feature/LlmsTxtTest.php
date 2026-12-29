<?php

namespace Tests\Feature;

use Tests\TestCase;

class LlmsTxtTest extends TestCase
{
    public function test_llms_txt_lists_the_public_entry_points_and_not_the_noindex_search(): void
    {
        $llms = (string) file_get_contents(public_path('llms.txt'));

        foreach (['/features', '/compare', '/donate'] as $path) {
            $this->assertStringContainsString('(https://www.zen-cart.com'.$path.')', $llms);
        }

        $this->assertStringNotContainsString('zen-cart.com/search', $llms);
        $this->assertStringNotContainsString('public search results', $llms);
    }
}
