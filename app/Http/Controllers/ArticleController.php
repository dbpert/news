<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Support\LynceusGate;
use App\Support\MostReadSelector;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    public function show(string $slug): Response
    {
        if (! empty($_SERVER['LYNCEUS_WHITE_RENDER'])) {
            $white_slug = LynceusGate::articleSlugFromWhitePath(
                (string) ($_SERVER['LYNCEUS_WHITE_TARGET'] ?? ''),
            );
            if ($white_slug !== null) {
                $slug = $white_slug;
            }
        }

        $article = Article::query()
            ->with(['category:id,name,slug', 'author:id,name', 'media'])
            ->where('slug', $slug)
            ->published()
            ->firstOrFail();

        $article->increment('views_count');

        $related = Article::query()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->published()
            ->where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->latest('published_at')
            ->take(4)
            ->get();

        return Inertia::render('public/article', [
            'article' => $article->fresh()->load(['category:id,name,slug', 'author:id,name', 'media']),
            'related' => $related,
            'most_read' => app(MostReadSelector::class)->forArticle($article),
        ]);
    }
}
