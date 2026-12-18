<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RssFeed extends Model
{
    protected $fillable = [
        'name',
        'url',
        'is_enabled',
        'default_category_id',
        'last_fetched_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'last_fetched_at' => 'datetime',
        ];
    }

    public function defaultCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'default_category_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'rss_feed_category');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function ingestLogs(): HasMany
    {
        return $this->hasMany(RssIngestLog::class);
    }
}
