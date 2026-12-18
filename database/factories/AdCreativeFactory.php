<?php

namespace Database\Factories;

use App\Models\AdCreative;
use App\Support\AdSlots;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdCreative>
 */
class AdCreativeFactory extends Factory
{
    protected $model = AdCreative::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slot_key = fake()->randomElement([
            AdSlots::HEADER_BANNER,
            AdSlots::HOME_RAIL,
            AdSlots::ARTICLE_RAIL,
            AdSlots::ARTICLE_MID,
        ]);
        $label = AdSlots::labels()[$slot_key] ?? $slot_key;

        return [
            'name' => fake()->words(3, true).' — '.$label,
            'slot_key' => $slot_key,
            'image_path' => null,
            'html_payload' => $this->placeholderHtml($slot_key, $label),
            'click_url' => fake()->optional(0.8)->url(),
            'is_active' => true,
            'starts_at' => now()->subDays(7),
            'ends_at' => now()->addMonths(3),
            'weight' => fake()->numberBetween(1, 10),
        ];
    }

    public function forSlot(string $slot_key): static
    {
        $label = AdSlots::labels()[$slot_key] ?? $slot_key;

        return $this->state(fn (array $attributes) => [
            'slot_key' => $slot_key,
            'html_payload' => $this->placeholderHtml($slot_key, $label),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    private function placeholderHtml(string $slot_key, string $label): string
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