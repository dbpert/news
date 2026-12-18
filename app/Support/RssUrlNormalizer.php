<?php

namespace App\Support;

class RssUrlNormalizer
{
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
}
