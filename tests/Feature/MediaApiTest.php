<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_index_can_be_searched_and_filtered(): void
    {
        Media::factory()->create([
            'title' => 'Sousou no Frieren',
            'genres' => ['Drama', 'Fantasy'],
        ]);

        Media::factory()->create([
            'title' => 'Kimetsu no Yaiba',
            'genres' => ['Action', 'Supernatural'],
        ]);

        $this->getJson('/api/media?search=frieren&genre=Fantasy')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Sousou no Frieren');

        $this->getJson('/api/media?type=anime&sort=title')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_media_can_be_created(): void
    {
        $response = $this->postJson('/api/media', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Test Media')
            ->assertJsonPath('data.type', 'anime')
            ->assertJsonPath('data.total_minutes', 288);

        $this->assertDatabaseHas('media', [
            'title' => 'Test Media',
            'type' => 'anime',
        ]);
    }

    public function test_media_title_is_required_and_unique(): void
    {
        $this->postJson('/api/media', $this->payload(['title' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');

        Media::factory()->create(['title' => 'Existing Media']);

        $this->postJson('/api/media', $this->payload(['title' => 'Existing Media']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_movie_requires_duration_and_anime_requires_episodes(): void
    {
        $movie = $this->payload([
            'title' => 'Movie Without Duration',
            'type' => 'movie',
        ]);
        unset($movie['episodes'], $movie['episode_duration']);

        $this->postJson('/api/media', $movie)
            ->assertStatus(422)
            ->assertJsonValidationErrors('duration_minutes');

        $anime = $this->payload(['title' => 'Anime Without Episodes']);
        unset($anime['episodes']);

        $this->postJson('/api/media', $anime)
            ->assertStatus(422)
            ->assertJsonValidationErrors('episodes');
    }

    public function test_media_detail_loads_collectors(): void
    {
        $media = Media::factory()->create();
        $user = User::factory()->create();

        $user->collectionItems()->create([
            'media_id' => $media->id,
            'status' => 'watching',
            'progress' => 2,
            'rating' => 9,
        ]);

        $this->getJson('/api/media/'.$media->id)
            ->assertOk()
            ->assertJsonPath('data.collectors_count', 1)
            ->assertJsonPath('data.collectors.0.name', $user->name)
            ->assertJsonPath('data.collectors.0.watch_status', 'watching');
    }

    public function test_media_can_be_updated_and_deleted(): void
    {
        $media = Media::factory()->create();

        $this->patchJson('/api/media/'.$media->id, [
            'title' => $media->title,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', $media->title);

        $this->patchJson('/api/media/'.$media->id, [
            'title' => 'Updated Media',
            'score' => 9.0,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Media')
            ->assertJsonPath('data.score', 9);

        $this->deleteJson('/api/media/'.$media->id)
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);

        $this->getJson('/api/media/'.$media->id)
            ->assertNotFound();
    }

    public function test_deleting_media_cascades_its_collection_items(): void
    {
        $media = Media::factory()->create();
        $user = User::factory()->create();

        $user->collectionItems()->create([
            'media_id' => $media->id,
            'status' => 'planned',
            'progress' => 0,
        ]);

        $this->deleteJson('/api/media/'.$media->id)
            ->assertOk();

        $this->assertDatabaseMissing('collection_items', [
            'media_id' => $media->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Test Media',
            'type' => 'anime',
            'genres' => ['Action', 'Fantasy'],
            'score' => 8.5,
            'release_year' => 2024,
            'synopsis' => 'Sinopsis media uji.',
            'episodes' => 12,
            'episode_duration' => 24,
        ], $overrides);
    }
}
