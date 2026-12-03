<?php

namespace Database\Factories;

use App\Enums\MediaType;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    protected $model = Media::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3),
            'type' => MediaType::Anime->value,
            'genres' => ['Action', 'Fantasy'],
            'score' => fake()->randomFloat(1, 5, 10),
            'release_year' => fake()->numberBetween(2000, 2024),
            'synopsis' => fake()->paragraph(),
            'episodes' => 12,
            'episode_duration' => 24,
            'duration_minutes' => null,
        ];
    }

    public function movie(): static
    {
        return $this->state(fn () => [
            'type' => MediaType::Movie->value,
            'episodes' => 1,
            'episode_duration' => null,
            'duration_minutes' => 120,
        ]);
    }
}
