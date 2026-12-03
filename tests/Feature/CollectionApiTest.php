<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_can_be_added_to_collection_and_duplicate_is_rejected(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create(['episodes' => 12]);

        $payload = [
            'media_id' => $media->id,
            'status' => 'watching',
            'progress' => 3,
            'rating' => 8,
        ];

        $this->postJson("/api/users/{$user->id}/collection", $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'watching')
            ->assertJsonPath('data.progress', 3)
            ->assertJsonPath('data.rating', 8);

        $this->assertDatabaseHas('collection_items', [
            'user_id' => $user->id,
            'media_id' => $media->id,
            'status' => 'watching',
            'progress' => 3,
            'rating' => 8,
        ]);

        $this->postJson("/api/users/{$user->id}/collection", $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('media_id');
    }

    public function test_collection_can_be_viewed_with_statistics(): void
    {
        $user = User::factory()->create();
        $anime = Media::factory()->create([
            'episodes' => 12,
            'genres' => ['Drama', 'Fantasy'],
        ]);
        $movie = Media::factory()->movie()->create([
            'genres' => ['Action'],
        ]);

        $user->collectionItems()->create([
            'media_id' => $anime->id,
            'status' => 'completed',
            'progress' => 12,
            'rating' => 10,
        ]);
        $user->collectionItems()->create([
            'media_id' => $movie->id,
            'status' => 'planned',
            'progress' => 0,
            'rating' => null,
        ]);

        $response = $this->getJson("/api/users/{$user->id}/collection");

        $response->assertOk()
            ->assertJsonPath('data.statistics.total_items', 2)
            ->assertJsonPath('data.statistics.completed', 1)
            ->assertJsonPath('data.statistics.planned', 1)
            ->assertJsonCount(2, 'data.items');

        $this->assertEquals(10, $response->json('data.statistics.average_rating'));
    }

    public function test_collection_item_can_be_updated(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create(['episodes' => 12]);

        $user->collectionItems()->create([
            'media_id' => $media->id,
            'status' => 'planned',
            'progress' => 0,
            'rating' => null,
        ]);

        $this->patchJson("/api/users/{$user->id}/collection/{$media->id}", [
            'status' => 'completed',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.progress', 12);

        $this->patchJson("/api/users/{$user->id}/collection/{$media->id}", [
            'rating' => 11,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rating');

        $this->patchJson("/api/users/{$user->id}/collection/{$media->id}", [
            'progress' => 99,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('progress');

        $this->patchJson("/api/users/{$user->id}/collection/{$media->id}", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_progress_automatically_changes_watch_status(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create(['episodes' => 12]);

        $user->collectionItems()->create([
            'media_id' => $media->id,
            'status' => 'planned',
            'progress' => 0,
        ]);

        $this->patchJson("/api/users/{$user->id}/collection/{$media->id}", [
            'progress' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'watching')
            ->assertJsonPath('data.progress', 5);

        $this->patchJson("/api/users/{$user->id}/collection/{$media->id}", [
            'progress' => 12,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.progress', 12);
    }

    public function test_media_can_be_removed_from_collection(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();

        $user->collectionItems()->create([
            'media_id' => $media->id,
            'status' => 'planned',
            'progress' => 0,
        ]);

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertOk();

        $this->assertDatabaseMissing('collection_items', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertNotFound();
    }

    public function test_media_must_exist_when_added_to_collection(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/users/{$user->id}/collection", [
            'media_id' => 99999,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('media_id');
    }
}
