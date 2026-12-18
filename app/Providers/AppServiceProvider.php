<?php

namespace App\Providers;

use App\Models\AdCreative;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Route::bind('ad', fn (string $value) => AdCreative::query()->findOrFail($value));
    }
}
