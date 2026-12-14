<?php

namespace App\Mcp;

use App\Support\LegacyTextDecoder;
use Filagora\Mcp\Contracts\Labels;

/**
 * Titles, forum names and descriptions as the forum pages show them: the imported ones are stored
 * with HTML entities and escaped quotes, and descriptions are HTML.
 */
final class ForumLabels implements Labels
{
    public function label(string $stored): string
    {
        return LegacyTextDecoder::decode($stored);
    }

    public function description(string $stored): string
    {
        $html = preg_replace('/<\/?(?:br|div|li|ol|p|ul)\b[^>]*>/i', ' $0', LegacyTextDecoder::renderDescription($stored)) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
