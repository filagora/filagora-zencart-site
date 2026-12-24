<?php

namespace App\Http\Middleware;

use App\Support\EarlyHints;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Sends the page's preconnects and Vite preloads as one `Link` header, so Cloudflare Early Hints
 * has something to replay.
 *
 * Without a Link header, every Early Hints lookup is a cache miss, which Cloudflare logs as a 504
 * with `requestSource: earlyHintsCache`. Those requests never reach this server, but they crowd
 * the zone's 5xx analytics.
 *
 * This does the job of Laravel's AddLinkHeadersForPreloadedAssets and adds the layout's
 * preconnects to it. It writes one header rather than two, so no proxy has to merge them.
 *
 * Vite's asset names change with every build, so the hints Cloudflare stored before a deploy name
 * the previous build until a response with new headers replaces them. Those files still load:
 * the deploy copies each build into the shared build directory and never prunes it.
 */
class AddEarlyHintLinkHeaders
{
    public function __construct(private readonly EarlyHints $earlyHints) {}

    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $response = $next($request);

        if (! $response instanceof Response) {
            return $response;
        }

        $links = [
            ...$this->earlyHints->preconnectLinks(),
            ...collect(Vite::preloadedAssets())
                ->map(fn (array $attributes, string $url): string => "<{$url}>; ".implode('; ', $attributes))
                ->values()
                ->all(),
        ];

        if ($links !== []) {
            $response->headers->set('Link', implode(', ', $links));
        }

        return $response;
    }
}
