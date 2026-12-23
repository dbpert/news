<?php

use App\Http\Controllers\Admin\AdCreativeController as AdminAdCreativeController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SubscriberController as AdminSubscriberController;
use App\Http\Controllers\Admin\RssFeedController as AdminRssFeedController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdTrackingController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/section/{slug}', [CategoryController::class, 'show'])->name('sections.show');
Route::get('/article/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/article/{slug}/index.html', [ArticleController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('articles.show.html');
Route::match(['get', 'head', 'post'], '/articles/{slug}', [ArticleController::class, 'show'])
    ->middleware('lynceus')
    ->name('articles.gated');
Route::match(['get', 'head', 'post'], '/articles/{slug}/index.html', [ArticleController::class, 'show'])
    ->middleware('lynceus')
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('articles.gated.html');
Route::get('/search', SearchController::class)->name('search');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:10,1')->name('newsletter.store');

Route::post('/ads/{ad}/impression', [AdTrackingController::class, 'impression'])
    ->middleware('throttle:120,1')
    ->name('ads.impression');
Route::get('/ads/{ad}/click', [AdTrackingController::class, 'click'])
    ->middleware('throttle:60,1')
    ->name('ads.click');

Route::get('/about', [PageController::class, 'about'])->name('pages.about');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::get('/privacy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('pages.terms');

Route::middleware(['auth', 'admin.access'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('articles/search', [AdminArticleController::class, 'search'])->name('articles.search');
    Route::post('articles/{article}/lynceus-gate', [AdminArticleController::class, 'uploadGate'])->name('articles.lynceus-gate');
    Route::resource('articles', AdminArticleController::class)->except(['show']);
    Route::get('categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::middleware('admin.role')->group(function () {
        Route::resource('ads', AdminAdCreativeController::class)->except(['show']);
        Route::get('subscribers', [AdminSubscriberController::class, 'index'])->name('subscribers.index');
        Route::get('subscribers/export', [AdminSubscriberController::class, 'export'])->name('subscribers.export');
        Route::resource('users', AdminUserController::class)->except(['show']);

        Route::get('rss', [AdminRssFeedController::class, 'index'])->name('rss.index');
        Route::post('rss', [AdminRssFeedController::class, 'store'])->name('rss.store');
        Route::put('rss/{rss}', [AdminRssFeedController::class, 'update'])->name('rss.update');
        Route::delete('rss/{rss}', [AdminRssFeedController::class, 'destroy'])->name('rss.destroy');
        Route::post('rss/{rss}/fetch', [AdminRssFeedController::class, 'fetch'])->name('rss.fetch');
        Route::post('rss/{rss}/categories', [AdminRssFeedController::class, 'storeCategory'])->name('rss.categories.store');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        $user = auth()->user();

        if ($user?->canAccessAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('home');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
