<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post> */
class PostFactory extends Factory
{
    protected $model = \App\Models\Post::class;

    public function definition(): array
    {
        $title = rtrim(fake()->sentence(6), '.');

        return [
            'title'        => $title,
            'slug'         => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'author_id'    => User::factory(),
            'excerpt'      => fake()->paragraph(),
            'body'         => collect(fake()->paragraphs(6))->map(fn ($p) => "<p>{$p}</p>")->implode("\n"),
            'status'       => 'published',
            'published_at' => now()->subDays(fake()->numberBetween(1, 200)),
            'view_count'   => fake()->numberBetween(0, 8000),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => 'draft', 'published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(fn () => ['status' => 'scheduled', 'published_at' => now()->addDays(3)]);
    }
}
