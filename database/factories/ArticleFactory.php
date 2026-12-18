<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    protected $model = Article::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(rand(6, 10));
        $title = rtrim($title, '.');
        $dek = fake()->sentence(rand(14, 22));

        return [
            'category_id' => Category::factory(),
            'author_id' => User::factory()->editor(),
            'title' => $title,
            'slug' => Str::slug($title),
            'dek' => $dek,
            'body' => $this->htmlBody(rand(3, 6)),
            'status' => 'published',
            'published_at' => fake()->dateTimeBetween('-14 days', 'now'),
            'is_featured' => false,
            'is_breaking' => false,
            'hero_image_path' => null,
            'hero_video_path' => null,
            'hero_video_embed_url' => null,
            'seo_title' => Str::limit($title, 60, ''),
            'seo_description' => Str::limit($dek, 155, ''),
            'views_count' => fake()->numberBetween(0, 25000),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
            'published_at' => null,
            'is_featured' => false,
            'is_breaking' => false,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'scheduled',
            'published_at' => fake()->dateTimeBetween('+1 day', '+14 days'),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
            'published_at' => fake()->dateTimeBetween('-14 days', 'now'),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    public function breaking(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_breaking' => true,
        ]);
    }

    private function htmlBody(int $paragraph_count): string
    {
        $paragraphs = [];
        for ($i = 0; $i < $paragraph_count; $i++) {
            $paragraphs[] = '<p>'.e(fake()->paragraph(rand(3, 6))).'</p>';
        }

        return implode("\n", $paragraphs);
    }
}