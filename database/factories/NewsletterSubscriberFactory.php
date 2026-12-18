<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    protected $model = NewsletterSubscriber::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'source' => fake()->randomElement(['site', 'footer', 'article', 'homepage']),
            'confirmed_at' => fake()->optional(0.85)->dateTimeBetween('-90 days', 'now'),
            'unsubscribed_at' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'confirmed_at' => fake()->dateTimeBetween('-90 days', 'now'),
            'unsubscribed_at' => null,
        ]);
    }

    public function unsubscribed(): static
    {
        return $this->state(fn (array $attributes) => [
            'confirmed_at' => fake()->dateTimeBetween('-120 days', '-30 days'),
            'unsubscribed_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ]);
    }
}