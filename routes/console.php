<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('news:ingest-rss')->everyThreeHours()->withoutOverlapping();

Schedule::command('news:prune-articles')
    ->dailyAt('03:15')
    ->withoutOverlapping()
    ->when(fn () => (int) config('news.article_retention_days', 30) > 0);
