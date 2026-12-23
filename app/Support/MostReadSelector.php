<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Collection;

class MostReadSelector
{
    public const DISPLAY_COUNT = 2;

    /**
     * @return Collection<int, Article>
     */
    public function forArticle(Article $article): Collection
    {
        $pool = $article->mostReadArticles()
            ->with(['category:id,name,slug'])
            ->published()
            ->where('articles.id', '!=', $article->id)
            ->get();

        if ($pool->count() > self::DISPLAY_COUNT) {
            return $pool->shuffle()->take(self::DISPLAY_COUNT)->values();
        }

        $selected = $pool->values();
        $needed = self::DISPLAY_COUNT - $selected->count();

        if ($needed <= 0) {
            return $selected;
        }

        $exclude_ids = $selected->pluck('id')->push($article->id)->all();

        $fallback = Article::query()
            ->with(['category:id,name,slug'])
            ->published()
            ->whereNotIn('id', $exclude_ids)
            ->orderByDesc('views_count')
            ->latest('published_at')
            ->take($needed)
            ->get();

        return $selected->concat($fallback)->values();
    }
}
