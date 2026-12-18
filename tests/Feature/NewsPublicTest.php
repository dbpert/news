<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders(): void
    {
        $this->seed();

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('public/home', false));
    }

    public function test_published_article_is_visible(): void
    {
        $author = User::factory()->editor()->create();
        $category = Category::factory()->create(['slug' => 'world', 'name' => 'World']);
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'slug' => 'test-story',
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/article', false)
                ->where('article.slug', 'test-story'));
    }

    public function test_draft_article_is_hidden(): void
    {
        $author = User::factory()->editor()->create();
        $category = Category::factory()->create();
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'draft',
            'published_at' => null,
            'slug' => 'draft-story',
        ]);

        $this->get(route('articles.show', $article->slug))->assertNotFound();
    }

    public function test_search_finds_published_articles(): void
    {
        $author = User::factory()->editor()->create();
        $category = Category::factory()->create();
        Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Satellite Launch Delayed Over Weather',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $this->get(route('search', ['q' => 'Satellite']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/search', false)
                ->has('articles.data', 1));
    }

    public function test_newsletter_subscribe(): void
    {
        $this->post(route('newsletter.store'), ['email' => 'reader@example.com'])
            ->assertRedirect();

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'reader@example.com',
        ]);

        $this->assertSame(1, NewsletterSubscriber::query()->count());
    }

    public function test_admin_dashboard_requires_role(): void
    {
        $reader = User::factory()->create(['role' => 'reader']);

        $this->actingAs($reader)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }
}
