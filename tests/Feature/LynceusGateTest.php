<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Support\LynceusGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LynceusGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_article_route_stays_open(): void
    {
        $author = User::factory()->editor()->create();
        $category = Category::factory()->create();
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'slug' => 'open-story',
        ]);

        $this->get('/article/'.$article->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('public/article', false));

        $this->get('/article/'.$article->slug.'/index.html')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('public/article', false));
    }

    public function test_gated_articles_route_requires_campaign_gate_folder(): void
    {
        config(['lynceus.gate_path' => storage_path('framework/testing/missing-lynceus-gate')]);

        $this->get('/articles/any-story')->assertStatus(503);
        $this->get('/articles/any-story/index.html')->assertStatus(503);
    }

    public function test_unsafe_gated_slug_is_rejected(): void
    {
        $this->get('/articles/Not_Safe')->assertStatus(404);
    }

    public function test_white_path_normalizer_accepts_news_article_paths(): void
    {
        $this->assertSame('/article/open-story', LynceusGate::localWhitePath('/article/open-story'));
        $this->assertSame('/article/open-story', LynceusGate::localWhitePath('https://worldframe.news/article/open-story'));
        $this->assertSame('/article/open-story', LynceusGate::localWhitePath('https://evil.example/article/open-story'));
        $this->assertSame('/articles/open-story', LynceusGate::localWhitePath('/articles/open-story/'));
        $this->assertSame('/articles/open-story/index.html', LynceusGate::localWhitePath('/articles/open-story/index.html'));
        $this->assertSame('/articles/open-story', LynceusGate::localWhitePath('https://worldframe.news/articles/open-story/'));
        $this->assertSame('open-story', LynceusGate::articleSlugFromWhitePath('/articles/open-story/index.html'));
        $this->assertNull(LynceusGate::localWhitePath('/articles/open-story/extra'));
        $this->assertTrue(LynceusGate::isSafeSlug('open-story'));
        $this->assertFalse(LynceusGate::isSafeSlug('../etc'));
        $this->assertSame('open-story', LynceusGate::slugFromPath('/articles/open-story/index.html'));
    }

    public function test_white_render_bootstrap_keeps_laravel_facades_available(): void
    {
        LynceusGate::bootLaravelForWhiteRender();

        $this->assertTrue(app()->bound('view'));
        $this->assertNotSame('', (string) config('app.name'));
    }
}
