<?php

namespace App\Console\Commands;

use App\Enums\ArticleOrigin;
use App\Models\Article;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PruneArticlesCommand extends Command
{
    protected $signature = 'news:prune-articles
                            {--days= : Override retention days (default from config)}
                            {--origins= : rss, editorial, or all (default from config)}
                            {--dry-run : List matches without deleting}';

    protected $description = 'Delete articles older than the retention window (default: RSS only)';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('news.article_retention_days', 30));
        if ($days <= 0) {
            $this->warn('Retention disabled (days <= 0). Nothing to prune.');

            return self::SUCCESS;
        }

        $origins_option = strtolower((string) ($this->option('origins') ?? config('news.article_retention_origins', 'rss')));
        $cutoff = Carbon::now()->subDays($days);
        $dry_run = (bool) $this->option('dry-run');

        $query = Article::query()
            ->with('media')
            ->where(function (Builder $builder) use ($cutoff) {
                $builder
                    ->where(function (Builder $inner) use ($cutoff) {
                        $inner->whereNotNull('published_at')->where('published_at', '<', $cutoff);
                    })
                    ->orWhere(function (Builder $inner) use ($cutoff) {
                        $inner->whereNull('published_at')->where('created_at', '<', $cutoff);
                    });
            });

        $this->applyOriginFilter($query, $origins_option);

        $count = (clone $query)->count();
        if ($count === 0) {
            $this->info("No articles older than {$days} day(s) (origins={$origins_option}).");

            return self::SUCCESS;
        }

        if ($dry_run) {
            $this->info("Dry run: would delete {$count} article(s) older than {$cutoff->toDateTimeString()} (origins={$origins_option}).");
            $query->orderBy('id')->limit(20)->get(['id', 'title', 'origin', 'published_at', 'created_at'])
                ->each(fn (Article $article) => $this->line(
                    sprintf(
                        '  #%d [%s] %s (%s)',
                        $article->id,
                        $article->origin?->value ?? '?',
                        Str::limit($article->title, 60),
                        optional($article->published_at ?? $article->created_at)->toDateString()
                    )
                ));

            return self::SUCCESS;
        }

        $deleted = 0;
        $query->orderBy('id')->chunkById(100, function ($articles) use (&$deleted) {
            foreach ($articles as $article) {
                $article->delete();
                $deleted++;
            }
        });

        $this->info("Deleted {$deleted} article(s) older than {$days} day(s) (origins={$origins_option}).");

        return self::SUCCESS;
    }

    private function applyOriginFilter(Builder $query, string $origins_option): void
    {
        if ($origins_option === 'all') {
            return;
        }

        if ($origins_option === 'editorial') {
            $query->where('origin', ArticleOrigin::Editorial);

            return;
        }

        $query->where('origin', ArticleOrigin::Rss);
    }
}
