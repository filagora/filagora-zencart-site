<?php

namespace App\Support;

/**
 * The published signature rules that a program can decide, applied to the stored source (Markdown,
 * or BBCode carried over from the old forum).
 *
 * @see https://docs.zen-cart.com/user/zen_cart_forum/signature/#signature-line-guidelines
 */
class SignatureRules
{
    public const MAX_LENGTH = 250;

    public const RULES = ['length', 'images', 'affiliate', 'plugin_link', 'links'];

    /** One business link and one per store; a program cannot count a member's stores. */
    private const MAX_OUTSIDE_LINKS = 2;

    private const AFFILIATE_PARAMETERS = ['aff', 'aff_id', 'affid', 'affiliate', 'affiliate_id', 'ref', 'refid'];

    private const AFFILIATE_HOSTS = [
        'amzn.to', 'anrdoezrs.net', 'awin1.com', 'dpbolvw.net', 'hop.clickbank.net', 'jdoqocy.com',
        'kqzyfj.com', 'linksynergy.com', 'rstyle.me', 'shareasale.com', 'tkqlhce.com',
    ];

    private const CODE_HOSTS = ['bitbucket.org', 'github.com', 'gitlab.com'];

    /**
     * The rules the signature breaks, in the order of `RULES`.
     *
     * @return list<string>
     */
    public function violations(string $signature): array
    {
        $links = $this->links($signature);
        $outside = array_filter($links, fn (array $link): bool => ! $this->isOn($link['host'], ['zen-cart.com']));

        return array_keys(array_filter(array_combine(self::RULES, [
            mb_strlen(trim(str_replace("\r", '', $signature))) > self::MAX_LENGTH,
            preg_match('/!\[|<img\b|\[img\b|\[attach\b/i', $signature) === 1,
            array_filter($links, $this->isAffiliate(...)) !== [],
            array_filter($outside, fn (array $link): bool => $this->isOn($link['host'], self::CODE_HOSTS)
                || str_ends_with(strtolower($link['path']), '.zip')) !== [],
            count($outside) > self::MAX_OUTSIDE_LINKS,
        ])));
    }

    /**
     * Each different web address in the source, however it is written. An image's address is not a
     * link: the image is reported by its own rule.
     *
     * @return list<array{host: string, path: string, query: string}>
     */
    private function links(string $signature): array
    {
        $signature = preg_replace('/!\[[^\]]*\]\([^)]*\)|\[img\b[^\]]*\].*?\[\/img\]|<img\b[^>]*>/is', ' ', $signature) ?? $signature;

        preg_match_all('~(?:https?://|\bwww\.)[^\s<>()\[\]{}"\'`]+~i', $signature, $matches);

        $links = [];

        foreach ($matches[0] as $url) {
            $url = rtrim($url, '.,;:!?*_/');
            $parts = parse_url(stripos($url, 'www.') === 0 ? 'https://'.$url : $url);

            if (! is_array($parts) || ! isset($parts['host'])) {
                continue;
            }

            $links[strtolower(preg_replace('~^https?://~i', '', $url) ?? $url)] = [
                'host' => strtolower($parts['host']),
                'path' => $parts['path'] ?? '',
                'query' => $parts['query'] ?? '',
            ];
        }

        return array_values($links);
    }

    /**
     * @param  array{host: string, path: string, query: string}  $link
     */
    private function isAffiliate(array $link): bool
    {
        parse_str(html_entity_decode($link['query']), $query);
        $names = array_map(strtolower(...), array_keys($query));

        return $this->isOn($link['host'], self::AFFILIATE_HOSTS)
            || array_intersect($names, self::AFFILIATE_PARAMETERS) !== []
            || (preg_match('/(^|\.)amazon\.[a-z.]+$/', $link['host']) === 1 && in_array('tag', $names, true));
    }

    /**
     * @param  list<string>  $domains
     */
    private function isOn(string $host, array $domains): bool
    {
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
