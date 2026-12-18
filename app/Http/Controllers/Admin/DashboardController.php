<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\AdCreative;
use App\Models\Article;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                'articles' => Article::query()->count(),
                'published' => Article::query()->where('status', ArticleStatus::Published)->count(),
                'categories' => Category::query()->count(),
                'ads' => AdCreative::query()->where('is_active', true)->count(),
                'subscribers' => NewsletterSubscriber::query()->whereNull('unsubscribed_at')->count(),
            ],
        ]);
    }
}
