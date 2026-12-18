<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleOrigin;
use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $term = $request->string('q')->toString();

        $articles = Article::query()
            ->with(['category:id,name', 'author:id,name'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $q->search($term))
            ->latest()
            ->paginate(15)
            ->withQueryString();


        return Inertia::render('admin/articles/index', [
            'articles' => $articles,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/articles/form', [
            'article' => null,
            'categories' => Category::query()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $article = Article::query()->create($this->validated($request));

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', 'Article created.');
    }

    public function edit(Article $article): Response
    {
        return Inertia::render('admin/articles/form', [
            'article' => $article->load(['category:id,name', 'author:id,name']),
            'categories' => Category::query()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $article->update($this->validated($request, $article));

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', 'Article updated.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'Article deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Article $article = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('articles', 'slug')->ignore($article?->id),
            ],
            'dek' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'status' => ['required', Rule::in(array_column(ArticleStatus::cases(), 'value'))],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'is_breaking' => ['boolean'],
            'hero_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'],
            'hero_video' => ['nullable', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:51200'],
            'hero_video_embed_url' => ['nullable', 'url', 'max:500'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'remove_hero_image' => ['boolean'],
            'remove_hero_video' => ['boolean'],
        ]);

        $slug = $data['slug'] ?? Str::slug($data['title']);
        if ($slug === '') {
            $slug = Str::random(8);
        }

        $payload = [
            'title' => $data['title'],
            'title_dedupe_key' => Article::makeTitleDedupeKey($data['title']),
            'slug' => $slug,
            'dek' => $data['dek'] ?? null,
            'body' => $data['body'],
            'category_id' => $data['category_id'],
            'status' => $data['status'],
            'published_at' => $data['published_at'] ?? ($data['status'] === ArticleStatus::Published->value ? now() : null),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'is_breaking' => (bool) ($data['is_breaking'] ?? false),
            'hero_video_embed_url' => $this->sanitizeEmbedUrl($data['hero_video_embed_url'] ?? null),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'author_id' => $article?->author_id ?? $request->user()->id,
            'origin' => ArticleOrigin::Editorial,
            'source_url' => null,
            'source_name' => null,
            'external_id' => null,
            'rss_feed_id' => null,
        ];

        if ($request->boolean('remove_hero_image') && $article?->hero_image_path) {
            Storage::disk('public')->delete($article->hero_image_path);
            $payload['hero_image_path'] = null;
        }

        if ($request->boolean('remove_hero_video') && $article?->hero_video_path) {
            Storage::disk('public')->delete($article->hero_video_path);
            $payload['hero_video_path'] = null;
        }

        if ($request->hasFile('hero_image')) {
            if ($article?->hero_image_path) {
                Storage::disk('public')->delete($article->hero_image_path);
            }
            $payload['hero_image_path'] = $request->file('hero_image')->store('articles/images', 'public');
        }

        if ($request->hasFile('hero_video')) {
            if ($article?->hero_video_path) {
                Storage::disk('public')->delete($article->hero_video_path);
            }
            $payload['hero_video_path'] = $request->file('hero_video')->store('articles/videos', 'public');
        }

        return $payload;
    }

    private function sanitizeEmbedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $allowed = ['youtube.com', 'www.youtube.com', 'youtu.be', 'vimeo.com', 'www.vimeo.com', 'player.vimeo.com'];

        if (! $host || ! in_array(strtolower($host), $allowed, true)) {
            return null;
        }

        return $url;
    }
}
