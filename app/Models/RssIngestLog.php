<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RssIngestLog extends Model
{
    protected $fillable = [
        'rss_feed_id',
        'fetched_at',
        'created_count',
        'skipped_dupes',
        'skipped_unmapped',
    ];

    protected function casts(): array
    {
        return [
            'fetched_at' => 'datetime',
            'created_count' => 'integer',
            'skipped_dupes' => 'integer',
            'skipped_unmapped' => 'integer',
        ];
    }

    public function feed(): BelongsTo
    {
        return $this->belongsTo(RssFeed::class, 'rss_feed_id');
    }
}
