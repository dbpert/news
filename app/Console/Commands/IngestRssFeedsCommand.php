<?php

namespace App\Console\Commands;

use App\Models\RssFeed;
use App\Services\RssFeedIngestor;
use Illuminate\Console\Command;

class IngestRssFeedsCommand extends Command
{
    protected $signature = 'news:ingest-rss {--feed= : Optional rss_feeds.id to ingest a single feed}';

    protected $description = 'Ingest enabled RSS/Atom feeds into published wire articles';

    public function handle(RssFeedIngestor $ingestor): int
    {
        $feed_id = $this->option('feed');

        if ($feed_id) {
            $feed = RssFeed::query()->find($feed_id);
            if (! $feed) {
                $this->error('Feed not found.');

                return self::FAILURE;
            }

            try {
                $result = $ingestor->ingestFeed($feed);
            } catch (\Throwable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            $this->info("Feed #{$feed->id}: created {$result['created']}, dupes {$result['skipped_dupes']}, unmapped {$result['skipped_unmapped']}");

            return self::SUCCESS;
        }

        $totals = $ingestor->ingestEnabled();
        $this->info(
            "Feeds {$totals['feeds']}: created {$totals['created']}, dupes {$totals['skipped_dupes']}, unmapped {$totals['skipped_unmapped']}"
        );

        return self::SUCCESS;
    }
}
