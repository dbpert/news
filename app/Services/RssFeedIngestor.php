<?php

namespace App\Services;

use App\Enums\ArticleOrigin;
use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\RssFeed;
use App\Models\RssIngestLog;
use App\Models\User;
use App\Support\RssUrlNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class RssFeedIngestor
{
    /**
     * @return array{created: int, skipped_dupes: int, skipped_unmapped: int}
     */
    public function ingestFeed(RssFeed $feed): array
    {
        $created = 0;
        $skipped_dupes = 0;
        $skipped_unmapped = 0;

        try {
            $xml = $this->fetchXml($feed->url);
            $items = $this->parseItems($xml);
            $feed->load('categories');
            $allowed = $feed->categories->keyBy('id');
            $allowed_by_slug = $feed->categories->keyBy(fn (Category $c) => $c->slug);
            $wire_author_id = $this->wireAuthorId();

            foreach ($items as $item) {
                $source_url = RssUrlNormalizer::normalize($item['link'] ?? null);
                if (! $source_url) {
                    $skipped_unmapped++;

                    continue;
                }

                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '') {
                    $skipped_dupes++;

                    continue;
                }

                $published_at = $item['published_at'] ?? now();
                $title_key = Article::makeTitleDedupeKey($title);
                $external_id = $item['guid'] ?: $source_url;

                $existing = Article::query()->where('source_url', $source_url)->first()
                    ?? Article::query()
                        ->where('rss_feed_id', $feed->id)
                        ->where('external_id', $external_id)
                        ->first()
                    ?? Article::query()
                        ->where('title_dedupe_key', $title_key)
                        ->whereDate('published_at', Carbon::parse($published_at)->toDateString())
                        ->first();

                if ($existing) {
                    if (
                        $existing->origin === ArticleOrigin::Rss
                        && ! empty($item['image_url'])
                        && ($existing->getAttributes()['hero_image_url'] ?? null) !== $item['image_url']
                    ) {
                        $existing->forceFill(['hero_image_url' => $item['image_url']])->save();
                    }
                    $skipped_dupes++;

                    continue;
                }

                $category_id = $this->mapCategoryId($item, $feed, $allowed, $allowed_by_slug);
                if ($category_id === null) {
                    $skipped_unmapped++;

                    continue;
                }

                $slug = $this->uniqueSlug($title);
                $body = $this->sanitizeHtml($item['content'] ?? $item['summary'] ?? '');
                if ($body === '') {
                    $body = '<p>'.e(Str::limit(strip_tags($item['summary'] ?? $title), 500)).'</p>';
                }

                Article::query()->create([
                    'category_id' => $category_id,
                    'author_id' => $wire_author_id,
                    'origin' => ArticleOrigin::Rss,
                    'source_url' => $source_url,
                    'source_name' => $feed->name,
                    'external_id' => $external_id,
                    'rss_feed_id' => $feed->id,
                    'title' => Str::limit($title, 255, ''),
                    'title_dedupe_key' => $title_key,
                    'slug' => $slug,
                    'dek' => Str::limit(strip_tags((string) ($item['summary'] ?? '')), 500, ''),
                    'body' => $body,
                    'status' => ArticleStatus::Published,
                    'published_at' => $published_at,
                    'is_featured' => false,
                    'is_breaking' => false,
                    'hero_image_url' => $item['image_url'] ?? null,
                    'views_count' => 0,
                ]);

                $created++;
            }

            $feed->forceFill([
                'last_fetched_at' => now(),
                'last_error' => null,
            ])->save();
        } catch (Throwable $e) {
            $feed->forceFill([
                'last_fetched_at' => now(),
                'last_error' => Str::limit($e->getMessage(), 2000),
            ])->save();

            throw $e;
        }

        RssIngestLog::query()->create([
            'rss_feed_id' => $feed->id,
            'fetched_at' => now(),
            'created_count' => $created,
            'skipped_dupes' => $skipped_dupes,
            'skipped_unmapped' => $skipped_unmapped,
        ]);

        return compact('created', 'skipped_dupes', 'skipped_unmapped');
    }

    /**
     * @return array{created: int, skipped_dupes: int, skipped_unmapped: int, feeds: int}
     */
    public function ingestEnabled(): array
    {
        $totals = ['created' => 0, 'skipped_dupes' => 0, 'skipped_unmapped' => 0, 'feeds' => 0];

        RssFeed::query()
            ->where('is_enabled', true)
            ->orderBy('id')
            ->each(function (RssFeed $feed) use (&$totals) {
                $totals['feeds']++;
                try {
                    $result = $this->ingestFeed($feed);
                    $totals['created'] += $result['created'];
                    $totals['skipped_dupes'] += $result['skipped_dupes'];
                    $totals['skipped_unmapped'] += $result['skipped_unmapped'];
                } catch (Throwable) {
                    // Error stored on feed; continue other feeds.
                }
            });

        return $totals;
    }

    private function fetchXml(string $url): string
    {
        $response = Http::timeout(25)
            ->withHeaders([
                'User-Agent' => 'WorldframeRSS/1.0 (+https://worldframe.news)',
                'Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml, */*',
            ])
            ->get($url);

        $response->throw();

        return $response->body();
    }

    /**
     * @return list<array{title: string, link: ?string, guid: ?string, summary: ?string, content: ?string, published_at: Carbon, image_url: ?string, categories: list<string>}>
     */
    private function parseItems(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($document === false) {
            throw new \RuntimeException('Unable to parse RSS/Atom XML.');
        }

        $document->registerXPathNamespace('atom', 'http://www.w3.org/2005/Atom');
        $document->registerXPathNamespace('media', 'http://search.yahoo.com/mrss/');
        $document->registerXPathNamespace('content', 'http://purl.org/rss/1.0/modules/content/');

        $items = [];

        if (isset($document->channel->item)) {
            foreach ($document->channel->item as $item) {
                $items[] = $this->mapRssItem($item);
            }
        } elseif (isset($document->entry)) {
            foreach ($document->entry as $entry) {
                $items[] = $this->mapAtomEntry($entry);
            }
        } else {
            $atom_entries = $document->xpath('//atom:entry') ?: [];
            foreach ($atom_entries as $entry) {
                $items[] = $this->mapAtomEntry($entry);
            }
        }

        return $items;
    }

    /**
     * @return array{title: string, link: ?string, guid: ?string, summary: ?string, content: ?string, published_at: Carbon, image_url: ?string, categories: list<string>}
     */
    private function mapRssItem(\SimpleXMLElement $item): array
    {
        $namespaces = $item->getNamespaces(true);
        $content = null;
        if (isset($namespaces['content'])) {
            $content_ns = $item->children($namespaces['content']);
            $content = (string) ($content_ns->encoded ?? '');
        }

        $image = $this->extractMediaImageUrl($item, $namespaces);
        if (
            ! $image
            && isset($item->enclosure['url'])
            && str_starts_with(strtolower((string) ($item->enclosure['type'] ?? 'image/')), 'image/')
        ) {
            $image = (string) $item->enclosure['url'];
        }
        if (! $image) {
            $image = $this->extractImageFromHtml((string) ($item->description ?? ''));
        }

        $categories = [];
        if (isset($item->category)) {
            foreach ($item->category as $category) {
                $categories[] = (string) $category;
            }
        }

        $pub = (string) ($item->pubDate ?? $item->published ?? '');

        return [
            'title' => (string) ($item->title ?? ''),
            'link' => (string) ($item->link ?? ''),
            'guid' => (string) ($item->guid ?? $item->link ?? ''),
            'summary' => (string) ($item->description ?? ''),
            'content' => $content ?: null,
            'published_at' => $this->parseDate($pub),
            'image_url' => $this->finalizeImageUrl($image),
            'categories' => $categories,
        ];
    }

    /**
     * @return array{title: string, link: ?string, guid: ?string, summary: ?string, content: ?string, published_at: Carbon, image_url: ?string, categories: list<string>}
     */
    private function mapAtomEntry(\SimpleXMLElement $entry): array
    {
        $link = null;
        if (isset($entry->link)) {
            foreach ($entry->link as $candidate) {
                $rel = (string) ($candidate['rel'] ?? 'alternate');
                $href = (string) ($candidate['href'] ?? '');
                if ($href && ($rel === 'alternate' || $rel === '')) {
                    $link = $href;
                    break;
                }
            }
            if (! $link) {
                $link = (string) ($entry->link[0]['href'] ?? $entry->link);
            }
        }

        $categories = [];
        if (isset($entry->category)) {
            foreach ($entry->category as $category) {
                $label = (string) ($category['term'] ?? $category['label'] ?? $category);
                if ($label !== '') {
                    $categories[] = $label;
                }
            }
        }

        $namespaces = $entry->getNamespaces(true);
        $image = $this->extractMediaImageUrl($entry, $namespaces);
        if (! $image) {
            $image = $this->extractImageFromHtml((string) ($entry->summary ?? $entry->content ?? ''));
        }

        $published = (string) ($entry->published ?? $entry->updated ?? '');

        return [
            'title' => (string) ($entry->title ?? ''),
            'link' => $link,
            'guid' => (string) ($entry->id ?? $link ?? ''),
            'summary' => (string) ($entry->summary ?? ''),
            'content' => (string) ($entry->content ?? '') ?: null,
            'published_at' => $this->parseDate($published),
            'image_url' => $this->finalizeImageUrl($image),
            'categories' => $categories,
        ];
    }

    /**
     * @param  array<string, string>  $namespaces
     */
    private function extractMediaImageUrl(\SimpleXMLElement $node, array $namespaces): ?string
    {
        $media_uri = $namespaces['media'] ?? 'http://search.yahoo.com/mrss/';
        $media = $node->children($media_uri);

        foreach (['content', 'thumbnail'] as $tag) {
            if (! isset($media->{$tag})) {
                continue;
            }

            foreach ($media->{$tag} as $candidate) {
                $attrs = $candidate->attributes();
                $url = isset($attrs['url']) ? trim((string) $attrs['url']) : '';
                if ($url !== '') {
                    return $url;
                }
            }
        }

        $node->registerXPathNamespace('media', $media_uri);
        foreach (['media:content', 'media:thumbnail'] as $query) {
            $matches = $node->xpath($query) ?: [];
            foreach ($matches as $match) {
                $url = trim((string) ($match['url'] ?? ''));
                if ($url !== '') {
                    return $url;
                }
            }
        }

        return null;
    }

    private function extractImageFromHtml(string $html): ?string
    {
        if ($html === '' || ! preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $matches)) {
            return null;
        }

        return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
    }

    private function finalizeImageUrl(?string $image): ?string
    {
        if (! $image) {
            return null;
        }

        $image = html_entity_decode(trim($image), ENT_QUOTES | ENT_HTML5);

        // Prefer a larger BBC CDN variant when the feed only ships a 240px thumb.
        // Use ${1} so "976" is not parsed as part of the backreference number.
        $image = preg_replace('#(/ace/standard/)240/#', '${1}976/', $image) ?? $image;
        $image = preg_replace('#(/news/)240/#', '${1}976/', $image) ?? $image;

        return RssUrlNormalizer::normalizeMedia($image);
    }

    private function parseDate(string $value): Carbon
    {
        if (trim($value) === '') {
            return now();
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return now();
        }
    }

    /**
     * @param  array{categories: list<string>}  $item
     * @param  \Illuminate\Support\Collection<int, Category>  $allowed
     * @param  \Illuminate\Support\Collection<string, Category>  $allowed_by_slug
     */
    private function mapCategoryId(array $item, RssFeed $feed, $allowed, $allowed_by_slug): ?int
    {
        foreach ($item['categories'] as $label) {
            $slug = Str::slug($label);
            if ($slug !== '' && $allowed_by_slug->has($slug)) {
                return $allowed_by_slug->get($slug)->id;
            }

            $match = $allowed->first(
                fn (Category $category) => strcasecmp($category->name, $label) === 0
            );
            if ($match) {
                return $match->id;
            }
        }

        if (
            $feed->default_category_id
            && $allowed->has($feed->default_category_id)
        ) {
            return $feed->default_category_id;
        }

        return null;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug(Str::limit($title, 80, ''));
        if ($base === '') {
            $base = 'wire-'.Str::random(8);
        }

        $slug = $base;
        $i = 2;
        while (Article::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function sanitizeHtml(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $html = strip_tags($html, '<p><br><a><ul><ol><li><strong><em><blockquote><h2><h3>');
        $html = preg_replace('/\son\w+="[^"]*"/i', '', $html) ?? $html;
        $html = preg_replace("/\son\w+='[^']*'/i", '', $html) ?? $html;

        return trim($html);
    }

    private function wireAuthorId(): int
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'wire@worldframe.news'],
            [
                'name' => 'Wire Desk',
                'password' => bcrypt(Str::random(32)),
                'role' => 'editor',
            ]
        );

        return $user->id;
    }
}
