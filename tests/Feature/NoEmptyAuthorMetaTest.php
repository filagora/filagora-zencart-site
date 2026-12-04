<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The layout used to print `<meta name="author" content="">` on every page. An empty author tag says
 * nothing, and the site has no author to name, so no page carries one.
 */
class NoEmptyAuthorMetaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function publicAddresses(): array
    {
        return [
            'home' => ['/'],
            'about' => ['/about'],
            'forums' => ['/forums'],
            'privacy' => ['/privacy'],
        ];
    }

    #[DataProvider('publicAddresses')]
    public function test_no_public_page_prints_an_author_meta_tag(string $address): void
    {
        $html = (string) $this->get($address)->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/<meta\s+name="author"/i', $html);
    }
}
