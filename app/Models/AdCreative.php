<?php

namespace App\Models;

use App\Support\AdMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdCreative extends Model
{
    /** @use HasFactory<\Database\Factories\AdCreativeFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slot_key',
        'image_path',
        'html_payload',
        'click_url',
        'is_active',
        'starts_at',
        'ends_at',
        'weight',
        'impressions_count',
        'clicks_count',
    ];

    protected $appends = [
        'image_url',
        'media_kind',
        'ctr',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'weight' => 'integer',
            'impressions_count' => 'integer',
            'clicks_count' => 'integer',
        ];
    }

    public function getCtrAttribute(): float
    {
        $impressions = (int) ($this->impressions_count ?? 0);
        if ($impressions <= 0) {
            return 0.0;
        }

        return round(((int) ($this->clicks_count ?? 0) / $impressions) * 100, 2);
    }

    public function scopeActiveForSlot(Builder $query, string $slot_key): Builder
    {
        $now = now();

        return $query
            ->where('slot_key', $slot_key)
            ->where('is_active', true)
            ->where(function (Builder $builder) use ($now) {
                $builder->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $builder) use ($now) {
                $builder->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    /**
     * Weighted random pick among active creatives for a slot.
     * Equal weights ≈ equal share; higher weight = more often.
     */
    public static function pickForSlot(string $slot_key): ?self
    {
        $candidates = static::query()->activeForSlot($slot_key)->get();
        if ($candidates->isEmpty()) {
            return null;
        }

        if ($candidates->count() === 1) {
            return $candidates->first();
        }

        $total_weight = (int) $candidates->sum(fn (self $ad) => max(1, (int) $ad->weight));
        $ticket = random_int(1, max(1, $total_weight));
        $running = 0;

        foreach ($candidates as $candidate) {
            $running += max(1, (int) $candidate->weight);
            if ($ticket <= $running) {
                return $candidate;
            }
        }

        return $candidates->last();
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        // Root-relative URL so creatives work regardless of APP_URL host.
        return '/storage/'.$this->image_path;
    }

    public function getMediaKindAttribute(): string
    {
        return AdMedia::kindFromPath($this->image_path);
    }
}
