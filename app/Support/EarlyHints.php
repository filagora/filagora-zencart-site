<?php

namespace App\Support;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\HtmlString;

/**
 * Collects the origins a page preconnects to so they can also be sent as a `Link` response header.
 *
 * Cloudflare Early Hints stores the `rel=preconnect` and `rel=preload` Link headers of a page's
 * response and replays them as a `103 Early Hints` on later requests, while PHP is still building
 * the page. A `<link>` tag alone is invisible to it. The layout calls preconnect() in place of
 * writing the tag, so the tag and the header can never drift apart. AddEarlyHintLinkHeaders
 * turns what was collected into the header.
 */
#[Scoped]
class EarlyHints
{
    /** @var array<string, bool> origin => crossorigin */
    private array $preconnects = [];

    public function preconnect(string $origin, bool $crossorigin = false): HtmlString
    {
        $this->preconnects[$origin] = $crossorigin;

        return new HtmlString(sprintf(
            '<link rel="preconnect" href="%s"%s>',
            e($origin),
            $crossorigin ? ' crossorigin' : '',
        ));
    }

    /**
     * @return list<string> One Link header value per origin, in the order the page declared them.
     */
    public function preconnectLinks(): array
    {
        $links = [];

        foreach ($this->preconnects as $origin => $crossorigin) {
            $links[] = "<{$origin}>; rel=preconnect".($crossorigin ? '; crossorigin' : '');
        }

        return $links;
    }
}
