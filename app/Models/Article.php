<?php

namespace App\Models;

use App\Enums\ArticleOrigin;
use App\Enums\ArticleStatus;
use App\Support\RssUrlNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Article extends Model
{
    /** @use HasFactory<\Database\Factories\ArticleFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'author_id',
        'origin',
        'source_url',
        'source_name',
        'external_id',
        'rss_feed_id',
        'title',
        'title_dedupe_key',
        'slug',
        'dek',
        'body',
        'status',
        'published_at',
        'is_featured',
        'is_breaking',
        'hero_image_path',
        'hero_image_url',
        'hero_video_path',
        'hero_video_embed_url',
        'seo_title',
        'seo_description',
        'views_count',
    ];

    protected $appends = [
        'hero_video_url',
    ];

    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'origin' => ArticleOrigin::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function rssFeed(): BelongsTo
    {
        return $this->belongsTo(RssFeed::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(ArticleMedia::class)->orderBy('sort_order');
    }

    public function mostReadArticles(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'article_most_reads',
            'article_id',
            'most_read_article_id',
        )->withTimestamps();
    }

    protected static function booted(): void
    {
        static::deleting(function (Article $article): void {
            $article->purgeLocalMedia();
        });
    }

    /**
     * Remove uploaded files from the public disk (RSS remote URLs are left alone).
     */
    public function purgeLocalMedia(): void
    {
        if ($this->hero_image_path) {
            Storage::disk('public')->delete($this->hero_image_path);
        }

        if ($this->hero_video_path) {
            Storage::disk('public')->delete($this->hero_video_path);
        }

        $media_items = $this->relationLoaded('media')
            ? $this->media
            : $this->media()->get();

        foreach ($media_items as $item) {
            if ($item->path) {
                Storage::disk('public')->delete($item->path);
            }
        }
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ArticleStatus::Published)
            ->where(function (Builder $builder) {
                $builder
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeSearch(Builder $query, string $phrase): Builder
    {
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $phrase).'%';

        return $query->where(function (Builder $builder) use ($like) {
            $builder
                ->where('title', 'like', $like)
                ->orWhere('dek', 'like', $like)
                ->orWhere('body', 'like', $like);
        });
    }

    /**
     * Prefer remote RSS image URL, then uploaded path.
     * Exposed to Inertia as hero_image_url for existing frontend contracts.
     */
    public function getHeroImageUrlAttribute(): ?string
    {
        if (! empty($this->attributes['hero_image_url'])) {
            return RssUrlNormalizer::rewriteHotlinkHostileCdn($this->attributes['hero_image_url']);
        }

        return $this->hero_image_path
            ? '/storage/'.$this->hero_image_path
            : null;
    }

    public function getHeroVideoUrlAttribute(): ?string
    {
        return $this->hero_video_path
            ? Storage::disk('public')->url($this->hero_video_path)
            : null;
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === ArticleStatus::Published
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    public function isRssOrigin(): bool
    {
        return $this->origin === ArticleOrigin::Rss;
    }

    public static function makeTitleDedupeKey(string $title): string
    {
        $normalized = Str::lower(trim(preg_replace('/\s+/u', ' ', $title) ?? $title));

        return Str::limit($normalized, 280, '');
    }
}
