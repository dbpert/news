<?php

namespace Tests\Feature;

use App\Enums\ArticleOrigin;
use App\Models\Article;
use App\Models\Category;
use App\Models\RssFeed;
use App\Models\User;
use App\Services\RssFeedIngestor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RssIngestTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_cannot_access_rss_admin(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)
            ->get(route('admin.rss.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_rss_index(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.rss.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/rss/index', false)
                ->has('feeds')
                ->has('categories'));
    }

    public function test_ingest_creates_rss_article_and_dedupes_by_url(): void
    {
        $category = Category::factory()->create([
            'name' => 'World',
            'slug' => 'world',
        ]);

        $feed = RssFeed::query()->create([
            'name' => 'Test Wire',
            'url' => 'https://example.com/feed.xml',
            'is_enabled' => true,
            'default_category_id' => $category->id,
        ]);
        $feed->categories()->sync([$category->id]);

        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test</title>
    <item>
      <title>Border Clash Spurs Emergency Diplomacy</title>
      <link>https://example.com/news/clash?utm_source=rss</link>
      <guid>https://example.com/news/clash</guid>
      <description>Diplomats meet overnight.</description>
      <pubDate>Mon, 18 Dec 2026 12:00:00 GMT</pubDate>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://example.com/feed.xml' => Http::response($xml, 200, ['Content-Type' => 'application/rss+xml']),
        ]);

        $ingestor = app(RssFeedIngestor::class);
        $first = $ingestor->ingestFeed($feed->fresh());
        $second = $ingestor->ingestFeed($feed->fresh());

        $this->assertSame(1, $first['created']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(1, $second['skipped_dupes']);

        $article = Article::query()->first();
        $this->assertNotNull($article);
        $this->assertSame(ArticleOrigin::Rss, $article->origin);
        $this->assertSame('https://example.com/news/clash', $article->source_url);
        $this->assertSame('Test Wire', $article->source_name);
        $this->assertSame('published', $article->status->value);
    }

    public function test_editorial_store_clears_source_fields(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.articles.store'), [
                'title' => 'Our Own Investigation',
                'body' => '<p>Exclusive reporting.</p>',
                'category_id' => $category->id,
                'status' => 'published',
                'is_featured' => false,
                'is_breaking' => false,
            ])
            ->assertRedirect();

        $article = Article::query()->where('title', 'Our Own Investigation')->first();
        $this->assertNotNull($article);
        $this->assertSame(ArticleOrigin::Editorial, $article->origin);
        $this->assertNull($article->source_url);
        $this->assertNull($article->rss_feed_id);
    }
}
