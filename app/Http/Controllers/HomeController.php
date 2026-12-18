<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $lead = Article::query()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->published()
            ->where('is_featured', true)
            ->latest('published_at')
            ->first();

        if (! $lead) {
            $lead = Article::query()
                ->with(['category:id,name,slug', 'author:id,name'])
                ->published()
                ->latest('published_at')
                ->first();
        }

        $secondary = Article::query()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->published()
            ->when($lead, fn ($query) => $query->where('id', '!=', $lead->id))
            ->latest('published_at')
            ->take(6)
            ->get();

        $exclude_ids = collect([$lead?->id])
            ->merge($secondary->pluck('id'))
            ->filter()
            ->values()
            ->all();

        $sections = Category::query()
            ->where('is_nav', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Category $category) use ($exclude_ids) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'articles' => Article::query()
                        ->with(['category:id,name,slug', 'author:id,name'])
                        ->published()
                        ->where('category_id', $category->id)
                        ->whereNotIn('id', $exclude_ids)
                        ->latest('published_at')
                        ->take(4)
                        ->get(),
                ];
            })
            ->filter(fn (array $section) => $section['articles']->isNotEmpty())
            ->values();

        $most_read = Article::query()
            ->with(['category:id,name,slug'])
            ->published()
            ->orderByDesc('views_count')
            ->take(8)
            ->get();

        $breaking = Article::query()
            ->with(['category:id,name,slug'])
            ->published()
            ->where('is_breaking', true)
            ->latest('published_at')
            ->take(5)
            ->get();

        return Inertia::render('public/home', [
            'lead' => $lead,
            'secondary' => $secondary,
            'sections' => $sections,
            'most_read' => $most_read,
            'breaking' => $breaking,
        ]);
    }
}
