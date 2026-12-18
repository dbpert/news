<?php

namespace App\Support;

class RssUrlNormalizer
{
    /**
     * Dedupe-friendly article/link normalization (strips tracking, sorts query).
     * Do not use for CDN image URLs that carry HMAC signatures in the query string.
     */
    public static function normalize(?string $url, bool $lowercase_path = true): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));
        if ($parts === false || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '/';
        if ($lowercase_path) {
            $path = strtolower($path);
        }
        $path = rtrim($path, '/') ?: '/';

        $query = [];
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $query);
            foreach (array_keys($query) as $key) {
                $lower = strtolower((string) $key);
                if (
                    str_starts_with($lower, 'utm_')
                    || in_array($lower, ['fbclid', 'gclid', 'mc_cid', 'mc_eid', 'ref', 'ref_src'], true)
                ) {
                    unset($query[$key]);
                }
            }
            ksort($query);
        }

        $normalized = $scheme.'://'.$host.$path;
        if ($query !== []) {
            $normalized .= '?'.http_build_query($query);
        }

        return $normalized;
    }

    /**
     * Image/CDN URLs: keep the original query string intact (signed params).
     */
    public static function normalizeMedia(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5);
        $url = self::rewriteHotlinkHostileCdn($url);

        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '/';

        $normalized = $scheme.'://'.$host.$path;
        if (! empty($parts['query'])) {
            $normalized .= '?'.$parts['query'];
        }

        return $normalized;
    }

    /**
     * Guardian RSS uses signed i.guim thumbs that 401 off-site; media.guim masters are public.
     */
    public static function rewriteHotlinkHostileCdn(string $url): string
    {
        if (preg_match('~^https?://i\.guim\.co\.uk/img/media/([^?\#]+)~i', $url, $matches)) {
            return 'https://media.guim.co.uk/'.$matches[1];
        }

        return $url;
    }
}
