<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $query = trim((string) $request->string('q'));

        $articles = Article::query()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->published()
            ->when($query !== '', fn ($builder) => $builder->search($query))
            ->when($query === '', fn ($builder) => $builder->whereRaw('1 = 0'))
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('public/search', [
            'query' => $query,
            'articles' => $articles,
        ]);
    }
}
