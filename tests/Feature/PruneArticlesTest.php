<?php

namespace Tests\Feature;

use App\Enums\ArticleOrigin;
use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneArticlesTest extends TestCase
{
    use RefreshDatabase;

    public function test_prunes_old_rss_articles_and_keeps_editorial(): void
    {
        $category = Category::factory()->create();
        $author = User::factory()->create();

        $old_rss = Article::factory()->create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'origin' => ArticleOrigin::Rss,
            'status' => ArticleStatus::Published,
            'published_at' => now()->subDays(45),
        ]);

        $fresh_rss = Article::factory()->create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'origin' => ArticleOrigin::Rss,
            'status' => ArticleStatus::Published,
            'published_at' => now()->subDays(3),
        ]);

        $old_editorial = Article::factory()->create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'origin' => ArticleOrigin::Editorial,
            'status' => ArticleStatus::Published,
            'published_at' => now()->subDays(90),
        ]);

        $this->artisan('news:prune-articles', ['--days' => 30, '--origins' => 'rss'])
            ->assertSuccessful();

        $this->assertDatabaseMissing('articles', ['id' => $old_rss->id]);
        $this->assertDatabaseHas('articles', ['id' => $fresh_rss->id]);
        $this->assertDatabaseHas('articles', ['id' => $old_editorial->id]);
    }
}
