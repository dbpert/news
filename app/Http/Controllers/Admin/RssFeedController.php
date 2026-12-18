<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\RssFeed;
use App\Services\RssFeedIngestor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RssFeedController extends Controller
{
    public function index(): Response
    {
        $feeds = RssFeed::query()
            ->with(['defaultCategory:id,name', 'categories:id,name,slug'])
            ->withCount('articles')
            ->latest('id')
            ->get()
            ->map(fn (RssFeed $feed) => [
                'id' => $feed->id,
                'name' => $feed->name,
                'url' => $feed->url,
                'is_enabled' => $feed->is_enabled,
                'default_category_id' => $feed->default_category_id,
                'default_category' => $feed->defaultCategory,
                'category_ids' => $feed->categories->pluck('id')->all(),
                'categories' => $feed->categories->map(fn (Category $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                ])->values(),
                'articles_count' => $feed->articles_count,
                'last_fetched_at' => optional($feed->last_fetched_at)?->toIso8601String(),
                'last_error' => $feed->last_error,
            ]);

        return Inertia::render('admin/rss/index', [
            'feeds' => $feeds,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'is_nav']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $feed = RssFeed::query()->create($data);
        $feed->categories()->sync($data['category_ids']);

        return redirect()
            ->route('admin.rss.index')
            ->with('success', 'RSS feed added.');
    }

    public function update(Request $request, RssFeed $rss): RedirectResponse
    {
        $data = $this->validated($request, $rss);
        $rss->update(collect($data)->except('category_ids')->all());
        $rss->categories()->sync($data['category_ids']);

        return redirect()
            ->route('admin.rss.index')
            ->with('success', 'RSS feed updated.');
    }

    public function destroy(RssFeed $rss): RedirectResponse
    {
        $rss->delete();

        return redirect()
            ->route('admin.rss.index')
            ->with('success', 'RSS feed removed.');
    }

    public function fetch(RssFeed $rss, RssFeedIngestor $ingestor): RedirectResponse
    {
        try {
            $result = $ingestor->ingestFeed($rss);
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.rss.index')
                ->with('error', 'Fetch failed: '.$e->getMessage());
        }

        return redirect()
            ->route('admin.rss.index')
            ->with(
                'success',
                "Fetched “{$rss->name}”: {$result['created']} new, {$result['skipped_dupes']} duplicates, {$result['skipped_unmapped']} unmapped."
            );
    }

    public function storeCategory(Request $request, RssFeed $rss): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_nav' => ['boolean'],
        ]);

        $slug = Str::slug($data['name']);
        if ($slug === '') {
            $slug = 'topic-'.Str::random(6);
        }

        $base = $slug;
        $i = 2;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        $max_sort = (int) Category::query()->max('sort_order');

        $category = Category::query()->create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => null,
            'sort_order' => $max_sort + 1,
            'is_nav' => (bool) ($data['is_nav'] ?? false),
        ]);

        $rss->categories()->syncWithoutDetaching([$category->id]);

        return redirect()
            ->route('admin.rss.index')
            ->with('success', "Category “{$category->name}” created and enabled for this feed.");
    }

    /**
     * @return array{name: string, url: string, is_enabled: bool, default_category_id: int|null, category_ids: list<int>}
     */
    private function validated(Request $request, ?RssFeed $feed = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:500'],
            'is_enabled' => ['boolean'],
            'default_category_id' => ['nullable', 'exists:categories,id'],
            'category_ids' => ['array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $category_ids = array_values(array_unique(array_map('intval', $data['category_ids'] ?? [])));
        $default_id = $data['default_category_id'] ?? null;

        if ($default_id && ! in_array((int) $default_id, $category_ids, true)) {
            $category_ids[] = (int) $default_id;
        }

        return [
            'name' => $data['name'],
            'url' => $data['url'],
            'is_enabled' => (bool) ($data['is_enabled'] ?? true),
            'default_category_id' => $default_id,
            'category_ids' => $category_ids,
        ];
    }
}
