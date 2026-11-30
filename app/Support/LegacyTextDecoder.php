<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class LegacyTextDecoder
{
    private static ?HtmlSanitizer $sanitizer = null;

    /**
     * Imported vBulletin titles/names were stored with literal HTML entities
     * (e.g. "Support Site Issues &amp; Questions") and escaped quotes/slashes
     * rather than the plain text they display as. Blade's `{{ }}` output
     * escaping then double-encodes that stored markup, so it must be
     * unescaped once here before display or an ampersand renders as the
     * literal text "&amp;" instead of "&".
     */
    public static function decode(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return html_entity_decode(stripslashes($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Same decoding, for legacy description fields that are rendered as HTML rather than plain
     * text. Only allow-listed elements, attributes and link schemes are kept, which also drops the
     * inline `style` and `class` that imported vBulletin descriptions carry (e.g.
     * `style="font-size: x-large; white-space: nowrap;"` on the security forum's blurb, which
     * otherwise renders oversized and unwrapped on the forums index).
     */
    public static function renderDescription(?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return '';
        }

        return trim(self::sanitizer()->sanitize(self::decode($value)));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowMediaSchemes(['http', 'https'])
                ->allowAttribute('color', 'font')
                ->allowAttribute('face', 'font')
                ->allowAttribute('size', 'font')
                // A description is a whole database field; the default limit would cut a long one.
                ->withMaxInputLength(-1),
        );
    }
}
