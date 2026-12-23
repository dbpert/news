<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ArticleMostReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_page_shows_two_most_read_stories(): void
    {
        $author = User::factory()->editor()->create();
        $category = Category::factory()->create();
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'slug' => 'current-story',
            'views_count' => 1,
        ]);

        Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHours(2),
            'views_count' => 50,
        ]);
        Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHours(3),
            'views_count' => 40,
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/article', false)
                ->has('most_read', 2)
                ->where('most_read.0.views_count', 50)
                ->where('most_read.1.views_count', 40));
    }

    public function test_curated_pool_of_two_is_shown_on_the_article_page(): void
    {
        $author = User::factory()->editor()->create();
        $category = Category::factory()->create();
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'slug' => 'curated-story',
        ]);
        $first = Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Pinned Alpha Headline',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        $second = Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Pinned Beta Headline',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'views_count' => 99999,
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $article->mostReadArticles()->sync([$first->id, $second->id]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('most_read', 2)
                ->where('most_read', fn ($stories) => collect($stories)->pluck('id')->sort()->values()->all() === collect([$first->id, $second->id])->sort()->values()->all()));
    }

    public function test_pool_larger_than_two_returns_two_members_of_the_pool(): void
    {
        $author = User::factory()->editor()->create();
        $category = Category::factory()->create();
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'slug' => 'rotating-story',
        ]);
        $pool = Article::factory()->count(4)->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        $article->mostReadArticles()->sync($pool->pluck('id')->all());

        $seen = [];
        for ($i = 0; $i < 20; $i++) {
            $response = $this->get(route('articles.show', $article->slug));
            $response->assertOk();
            $ids = collect($response->original->getData()['page']['props']['most_read'] ?? [])->pluck('id');
            $this->assertCount(2, $ids);
            $this->assertTrue($ids->diff($pool->pluck('id'))->isEmpty());
            $seen = array_unique([...$seen, ...$ids->all()]);
        }

        $this->assertGreaterThan(2, count($seen));
    }

    public function test_editor_can_search_articles_by_title_and_save_most_read_pool(): void
    {
        $editor = User::factory()->editor()->create();
        $category = Category::factory()->create();
        $article = Article::factory()->create([
            'author_id' => $editor->id,
            'category_id' => $category->id,
            'title' => 'Editable Story Title',
            'slug' => 'editable-story-title',
            'status' => 'draft',
            'published_at' => null,
            'body' => '<p>Body</p>',
        ]);
        $match = Article::factory()->create([
            'author_id' => $editor->id,
            'category_id' => $category->id,
            'title' => 'Climate Summit Opens In Geneva',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        Article::factory()->create([
            'author_id' => $editor->id,
            'category_id' => $category->id,
            'title' => 'Unrelated Markets Wrap',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $this->actingAs($editor)
            ->getJson(route('admin.articles.search', ['q' => 'Climate', 'exclude_id' => $article->id]))
            ->assertOk()
            ->assertJsonCount(1, 'articles')
            ->assertJsonPath('articles.0.id', $match->id);

        $this->actingAs($editor)
            ->put(route('admin.articles.update', $article), [
                'title' => $article->title,
                'slug' => $article->slug,
                'dek' => $article->dek,
                'body' => $article->body,
                'category_id' => $article->category_id,
                'status' => 'draft',
                'published_at' => '',
                'is_featured' => false,
                'is_breaking' => false,
                'most_read_ids' => [$match->id],
            ])
            ->assertRedirect(route('admin.articles.edit', $article));

        $this->assertDatabaseHas('article_most_reads', [
            'article_id' => $article->id,
            'most_read_article_id' => $match->id,
        ]);
    }
}
