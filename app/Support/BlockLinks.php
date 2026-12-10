<?php

namespace App\Support;

/**
 * The one rule for where a link in a content block opens: a link to another site opens in a new
 * window, a link to this site stays in the same one. Blocks print the result inside the `<a>` tag.
 */
class BlockLinks
{
    /**
     * ` target="_blank" rel="noopener noreferrer"` for an address on another site, else nothing.
     */
    public static function attributes(?string $url): string
    {
        return self::isExternal($url) ? ' target="_blank" rel="noopener noreferrer"' : '';
    }

    public static function isExternal(?string $url): bool
    {
        $url = trim(html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if (preg_match('#^(?:https?:)?//#i', $url) !== 1) {
            return false;
        }

        $host = parse_url(str_starts_with($url, '//') ? 'https:'.$url : $url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        return ! in_array(self::bare($host), self::ownHosts(), true);
    }

    /**
     * @return list<string>
     */
    private static function ownHosts(): array
    {
        $hosts = [(string) parse_url((string) config('app.url'), PHP_URL_HOST)];

        if (app()->bound('request')) {
            $hosts[] = request()->getHost();
        }

        return array_values(array_unique(array_filter(array_map(static fn (string $host): string => self::bare($host), $hosts))));
    }

    private static function bare(string $host): string
    {
        $host = strtolower(trim($host, '.'));

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }
}
