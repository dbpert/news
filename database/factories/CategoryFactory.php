<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(rand(1, 2), true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'description' => fake()->optional(0.7)->sentence(12),
            'sort_order' => fake()->numberBetween(0, 100),
            'is_nav' => true,
        ];
    }

    public function hiddenFromNav(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_nav' => false,
        ]);
    }
}