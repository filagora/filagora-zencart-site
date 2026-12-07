<?php

namespace App\Support;

use Filagora\Cms\Models\CmsPage;
use Filagora\Forums\Models\Thread;
use Illuminate\Support\Str;

class MetaDescription
{
    public const DEFAULT_LIMIT = 160;

    /**
     * What a CMS page offers search engines: its SEO description, or when that is blank its excerpt
     * (whitespace collapsed, shortened), or an empty string so the layout supplies the site default.
     * Always a string: `@section` opens a block when its second argument is null.
     */
    public static function forPage(CmsPage $page): string
    {
        $own = trim((string) $page->seo_description);

        return $own !== '' ? $own : self::fromPlainText($page->excerpt);
    }

    /**
     * Page 2 and later of a thread, which would otherwise repeat page 1's description:
     * "Zen Cart forum | Section | Forum | Thread | Page 2". The title gives way when it is long,
     * so the page number is never cut off.
     */
    public static function forThreadPage(Thread $thread, int $page): string
    {
        $before = implode(' | ', array_filter([
            'Zen Cart forum',
            LegacyTextDecoder::decode($thread->forum->group?->name),
            LegacyTextDecoder::decode($thread->forum->name),
        ])).' | ';
        $after = ' | Page '.$page;
        $room = max(20, self::DEFAULT_LIMIT - mb_strlen($before.$after));
        $title = LegacyTextDecoder::decode($thread->title);

        return $before.(mb_strlen($title) > $room ? Str::limit($title, $room - 3, '...') : $title).$after;
    }

    /**
     * From text that may contain markup or entities (plugin and forum
     * descriptions): strip tags, decode entities, collapse whitespace, shorten.
     */
    public static function fromMarkup(?string $text, int $limit = self::DEFAULT_LIMIT): string
    {
        $plain = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5);

        return self::fromPlainText($plain, $limit);
    }

    /**
     * From text that is already plain (an extracted post excerpt): collapse
     * whitespace and shorten. Tags are not stripped, so a literal "a < b" in a
     * post survives.
     */
    public static function fromPlainText(?string $text, int $limit = self::DEFAULT_LIMIT): string
    {
        $collapsed = trim((string) preg_replace('/\s+/u', ' ', (string) $text));

        return Str::limit($collapsed, $limit, '...');
    }
}
