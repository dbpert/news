<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function show(string $slug): Response
    {
        $category = Category::query()->where('slug', $slug)->firstOrFail();

        $articles = Article::query()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->published()
            ->where('category_id', $category->id)
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('public/category', [
            'category' => $category,
            'articles' => $articles,
        ]);
    }
}
