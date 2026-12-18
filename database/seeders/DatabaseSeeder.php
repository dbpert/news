<?php

namespace Database\Seeders;

use App\Models\AdCreative;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\RssFeed;
use App\Models\User;
use App\Support\AdSlots;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin',
            'email' => 'admin@worldframe.news',
            'password' => Hash::make('password'),
        ]);

        User::factory()->editor()->create([
            'name' => 'Editor',
            'email' => 'editor@worldframe.news',
            'password' => Hash::make('password'),
        ]);

        User::factory()->editor()->create([
            'name' => 'Wire Desk',
            'email' => 'wire@worldframe.news',
            'password' => Hash::make(Str::random(32)),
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
            AdCreative::factory()->forSlot($slot_key)->create([
                'name' => $label,
                'click_url' => 'https://example.com/worldframe/'.$slot_key,
                'is_active' => true,
                'starts_at' => now()->subDay(),
                'ends_at' => null,
                'weight' => 5,
            ]);
        }

        NewsletterSubscriber::factory()->count(5)->confirmed()->create([
            'source' => 'site',
        ]);
    }
}