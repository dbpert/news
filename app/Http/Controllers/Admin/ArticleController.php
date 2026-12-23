<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleOrigin;
use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Support\LynceusGate;
use App\Support\LynceusGatePackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

    public function search(Request $request): JsonResponse
    {
        $term = $request->string('q')->trim()->toString();
        $exclude_id = $request->integer('exclude_id');

        $articles = Article::query()
            ->when($term !== '', fn ($query) => $query->where('title', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%'))
            ->when($exclude_id > 0, fn ($query) => $query->where('id', '!=', $exclude_id))
            ->latest('id')
            ->limit(12)
            ->get(['id', 'title', 'slug', 'status']);

        return response()->json([
            'articles' => $articles,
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
            'article' => $article->load([
                'category:id,name',
                'author:id,name',
                'mostReadArticles:id,title,slug,status',
            ]),
            'categories' => Category::query()->orderBy('sort_order')->get(['id', 'name']),
            'lynceus_gate' => [
                'slug' => $article->slug,
                'safe_slug' => LynceusGate::isSafeSlug($article->slug),
                'deployed' => LynceusGatePackage::isDeployed($article->slug),
            ],
        ]);
    }

    public function uploadGate(Request $request, Article $article): RedirectResponse
    {
        $request->validate([
            'gate_zip' => ['required', 'file', 'extensions:zip', 'max:'.LynceusGatePackage::MAX_KILOBYTES],
        ]);

        LynceusGatePackage::deploy($article->slug, $request->file('gate_zip'));

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', 'Campaign zip unpacked to lynceus-gate/'.$article->slug.'/.');
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $article->update($this->validated($request, $article));
        $this->syncMostRead($request, $article);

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
            'published_timezone' => ['nullable', 'timezone'],
            'is_featured' => ['boolean'],
            'is_breaking' => ['boolean'],
            'hero_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'],
            'hero_video' => ['nullable', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:51200'],
            'hero_video_embed_url' => ['nullable', 'url', 'max:500'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'remove_hero_image' => ['boolean'],
            'remove_hero_video' => ['boolean'],
            'most_read_ids' => ['nullable', 'array'],
            'most_read_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('articles', 'id'),
                Rule::notIn(array_filter([$article?->id])),
            ],
        ]);

        $payload = [
            'title' => $data['title'],
            'title_dedupe_key' => Article::makeTitleDedupeKey($data['title']),
            'slug' => $this->uniqueSlug($data['slug'] ?? null, $data['title'], $article?->id),
            'dek' => $data['dek'] ?? null,
            'body' => $data['body'],
            'category_id' => $data['category_id'],
            'status' => $data['status'],
            'published_at' => $this->resolvePublishedAt($data, $request),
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolvePublishedAt(array $data, Request $request): mixed
    {
        $status = $data['status'];
        $raw = $data['published_at'] ?? null;

        if (! filled($raw)) {
            return $status === ArticleStatus::Published->value ? now() : null;
        }

        $timezone = $data['published_timezone'] ?? $request->input('published_timezone') ?: config('app.timezone');

        try {
            $published_at = Carbon::parse($raw, $timezone)->utc();
        } catch (\Throwable) {
            $published_at = Carbon::parse($raw);
        }

        // Status Published means the story should be live now; use Scheduled for a future slot.
        if ($status === ArticleStatus::Published->value && $published_at->greaterThan(now())) {
            return now();
        }

        return $published_at;
    }

    private function syncMostRead(Request $request, Article $article): void
    {
        $ids = collect($request->input('most_read_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0 && $id !== $article->id)
            ->unique()
            ->values()
            ->all();

        $article->mostReadArticles()->sync($ids);
    }

    private function uniqueSlug(?string $slug, string $title, ?int $ignore_id = null): string
    {
        $base = Str::slug(filled($slug) ? $slug : $title);
        if ($base === '') {
            $base = 'article-'.Str::lower(Str::random(8));
        }

        $candidate = $base;
        $i = 2;
        while (
            Article::query()
                ->where('slug', $candidate)
                ->when($ignore_id, fn ($query) => $query->where('id', '!=', $ignore_id))
                ->exists()
        ) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }
}
