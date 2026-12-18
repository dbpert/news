<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\AdCreative;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\RssFeed;
use App\Models\User;
use App\Support\AdSlots;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Production-safe seeder: no factories / faker (works with composer --no-dev).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Plain passwords — User model casts `password` => hashed.
        User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@worldframe.news',
            'password' => 'password',
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        User::query()->create([
            'name' => 'Editor',
            'email' => 'editor@worldframe.news',
            'password' => 'password',
            'role' => UserRole::Editor,
            'email_verified_at' => now(),
        ]);

        User::query()->create([
            'name' => 'Wire Desk',
            'email' => 'wire@worldframe.news',
            'password' => Str::random(32),
            'role' => UserRole::Editor,
            'email_verified_at' => now(),
        ]);

        $nav_categories = [
            ['name' => 'World', 'sort_order' => 1],
            ['name' => 'Politics', 'sort_order' => 2],
            ['name' => 'Business', 'sort_order' => 3],
            ['name' => 'Technology', 'sort_order' => 4],
            ['name' => 'Climate', 'sort_order' => 5],
            ['name' => 'Culture', 'sort_order' => 6],
            ['name' => 'Opinion', 'sort_order' => 7],
            ['name' => 'Video', 'sort_order' => 8],
        ];

        $categories_by_slug = [];
        foreach ($nav_categories as $row) {
            $slug = Str::slug($row['name']);
            $categories_by_slug[$slug] = Category::query()->create([
                'name' => $row['name'],
                'slug' => $slug,
                'description' => "Worldframe coverage of {$row['name']}.",
                'sort_order' => $row['sort_order'],
                'is_nav' => true,
            ]);
        }

        $world_id = $categories_by_slug['world']->id;
        $tech_id = $categories_by_slug['technology']->id;
        $climate_id = $categories_by_slug['climate']->id;

        $bbc_world = RssFeed::query()->create([
            'name' => 'BBC World',
            'url' => 'https://feeds.bbci.co.uk/news/world/rss.xml',
            'is_enabled' => false,
            'default_category_id' => $world_id,
        ]);
        $bbc_world->categories()->sync([$world_id, $climate_id]);

        $nasa = RssFeed::query()->create([
            'name' => 'NASA Breaking News',
            'url' => 'https://www.nasa.gov/rss/dyn/breaking_news.rss',
            'is_enabled' => false,
            'default_category_id' => $tech_id,
        ]);
        $nasa->categories()->sync([$tech_id, $climate_id]);

        $guardian = RssFeed::query()->create([
            'name' => 'Guardian World',
            'url' => 'https://www.theguardian.com/world/rss',
            'is_enabled' => false,
            'default_category_id' => $world_id,
        ]);
        $guardian->categories()->sync([$world_id]);

        $ad_slots = [
            AdSlots::HEADER_BANNER => 'Worldframe header banner',
            AdSlots::HOME_RAIL => 'Worldframe home rail',
            AdSlots::ARTICLE_RAIL => 'Worldframe article sidebar',
            AdSlots::ARTICLE_MID => 'Worldframe article mid-page',
        ];

        foreach ($ad_slots as $slot_key => $label) {
            AdCreative::query()->create([
                'name' => $label,
                'slot_key' => $slot_key,
                'image_path' => null,
                'html_payload' => $this->adPlaceholderHtml($slot_key, $label),
                'click_url' => 'https://example.com/worldframe/'.$slot_key,
                'is_active' => true,
                'starts_at' => now()->subDay(),
                'ends_at' => null,
                'weight' => 5,
            ]);
        }

        foreach (range(1, 5) as $index) {
            NewsletterSubscriber::query()->create([
                'email' => "subscriber{$index}@example.com",
                'source' => 'site',
                'confirmed_at' => now()->subDays($index),
                'unsubscribed_at' => null,
            ]);
        }
    }

    private function adPlaceholderHtml(string $slot_key, string $label): string
    {
        return sprintf(
            '<div class="wf-ad wf-ad--%s" data-slot="%s" style="border:1px dashed #94a3b8;padding:1rem;text-align:center;background:#f8fafc;color:#334155;font-family:system-ui,sans-serif;font-size:14px;">'
            .'<strong>Advertisement</strong><br><span>%s</span>'
            .'</div>',
            e($slot_key),
            e($slot_key),
            e($label)
        );
    }
}
