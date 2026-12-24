<?php

namespace Tests\Feature;

use App\Http\Middleware\AddEarlyHintLinkHeaders;
use App\Support\EarlyHints;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Cloudflare Early Hints can only replay hints a page's response sends as Link headers.
 */
class EarlyHintLinkHeadersTest extends TestCase
{
    private ?string $publicPath = null;

    protected function tearDown(): void
    {
        if ($this->publicPath !== null) {
            File::deleteDirectory($this->publicPath);
        }

        parent::tearDown();
    }

    public function test_a_page_sends_the_layouts_preconnects_as_one_link_header(): void
    {
        $response = $this->get(route('forums.index'))->assertOk();

        $this->assertCount(1, $response->headers->all('link'));
        $this->assertSame(
            '<https://fonts.googleapis.com>; rel=preconnect, '
                .'<https://fonts.gstatic.com>; rel=preconnect; crossorigin, '
                .'<https://cdnjs.cloudflare.com>; rel=preconnect',
            $response->headers->get('Link'),
        );

        // The tags the browser reads from the HTML are unchanged.
        $response->assertSee('<link rel="preconnect" href="https://fonts.googleapis.com">', false);
        $response->assertSee('<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>', false);
        $response->assertSee('<link rel="preconnect" href="https://cdnjs.cloudflare.com">', false);
    }

    public function test_a_page_built_with_vite_also_preloads_its_assets(): void
    {
        $this->usePublicPathWithBuildManifest();

        $link = (string) $this->get(route('forums.index'))->assertOk()->headers->get('Link');

        $this->assertStringStartsWith('<https://fonts.googleapis.com>; rel=preconnect, ', $link);
        $this->assertStringContainsString('/build/assets/app-test.css>; rel="preload"; as="style"', $link);
        $this->assertStringContainsString('/build/assets/app-test.js>; rel="modulepreload"', $link);
    }

    public function test_a_response_that_declared_no_hints_gets_no_link_header(): void
    {
        $response = (new AddEarlyHintLinkHeaders(new EarlyHints))->handle(
            Request::create('/'),
            fn (): Response => new Response('{"ok":true}', 200, ['Content-Type' => 'application/json']),
        );

        $this->assertFalse($response->headers->has('Link'));
    }

    public function test_hints_collected_in_one_request_do_not_leak_into_the_next(): void
    {
        app(EarlyHints::class)->preconnect('https://example.test');
        $this->assertNotSame([], app(EarlyHints::class)->preconnectLinks());

        app()->forgetScopedInstances();

        $this->assertSame([], app(EarlyHints::class)->preconnectLinks());
    }

    private function usePublicPathWithBuildManifest(): void
    {
        $this->publicPath = storage_path('framework/testing/early-hints-public-'.uniqid());
        File::ensureDirectoryExists($this->publicPath.'/build');
        File::put($this->publicPath.'/build/manifest.json', json_encode([
            'resources/css/app.css' => ['file' => 'assets/app-test.css', 'src' => 'resources/css/app.css', 'isEntry' => true],
            'resources/js/app.js' => ['file' => 'assets/app-test.js', 'src' => 'resources/js/app.js', 'isEntry' => true],
        ]));

        $this->app->usePublicPath($this->publicPath);
    }
}
