<?php

namespace App\Http\Controllers\Api;

use App\Enums\WatchStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCollectionItemRequest;
use App\Http\Requests\UpdateCollectionItemRequest;
use App\Http\Resources\CollectionItemResource;
use App\Http\Resources\UserResource;
use App\Models\CollectionItem;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class CollectionController extends Controller
{
    public function index(User $user): JsonResponse
    {
        $items = $user->collectionItems()
            ->with('media')
            ->orderByDesc('created_at')
            ->get();

        $user->loadCount('collectionItems');

        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'items' => CollectionItemResource::collection($items),
                'statistics' => $this->statistics($items),
            ],
        ]);
    }

    public function store(StoreCollectionItemRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();
        $media = Media::findOrFail($data['media_id']);

        $item = $user->collectionItems()->create([
            'media_id' => $media->id,
            'status' => WatchStatus::Planned,
            'progress' => 0,
            'rating' => $data['rating'] ?? null,
        ]);

        $item->setRelation('media', $media);
        $item->setRelation('user', $user);

        if (array_key_exists('progress', $data)) {
            $item->updateProgress((int) $data['progress']);
        }

        if (array_key_exists('status', $data)) {
            $item->markStatus(WatchStatus::from($data['status']));
        }

        $item->save();
        $item->load('media', 'user');

        return response()->json([
            'message' => 'Media "'.$media->title.'" ditambahkan ke koleksi '.$user->name.'.',
            'data' => new CollectionItemResource($item),
        ], 201);
    }

    public function update(UpdateCollectionItemRequest $request, User $user, Media $media): JsonResponse
    {
        $item = $user->collectionItems()->where('media_id', $media->id)->first();

        if ($item === null) {
            return response()->json([
                'message' => 'Media "'.$media->title.'" tidak ada di koleksi '.$user->name.'.',
            ], 404);
        }

        $data = $request->validated();
        $item->setRelation('media', $media);
        $item->setRelation('user', $user);

        if (array_key_exists('progress', $data)) {
            $item->updateProgress((int) $data['progress']);
        }

        if (array_key_exists('status', $data)) {
            $item->markStatus(WatchStatus::from($data['status']));
        }

        if (array_key_exists('rating', $data)) {
            $item->setRating($data['rating'] !== null ? (int) $data['rating'] : null);
        }

        $item->save();
        $item->load('media', 'user');

        return response()->json([
            'message' => 'Koleksi "'.$media->title.'" berhasil diperbarui.',
            'data' => new CollectionItemResource($item),
        ]);
    }

    public function destroy(User $user, Media $media): JsonResponse
    {
        $item = $user->collectionItems()->where('media_id', $media->id)->first();

        if ($item === null) {
            return response()->json([
                'message' => 'Media "'.$media->title.'" tidak ada di koleksi '.$user->name.'.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'message' => 'Media "'.$media->title.'" dihapus dari koleksi '.$user->name.'.',
        ]);
    }

    /**
     * @param  Collection<int, CollectionItem>  $items
     * @return array<string, mixed>
     */
    private function statistics(Collection $items): array
    {
        $statusCounts = [
            WatchStatus::Planned->value => 0,
            WatchStatus::Watching->value => 0,
            WatchStatus::Completed->value => 0,
            WatchStatus::Dropped->value => 0,
        ];

        $ratings = [];
        $watchedEpisodes = 0;
        $watchedMinutes = 0.0;
        $genreCounts = [];

        foreach ($items as $item) {
            $statusCounts[$item->status->value]++;
            $episodes = max(1, $item->media->episodes);
            $watchedEpisodes += $item->progress;
            $watchedMinutes += $item->media->totalMinutes() * ($item->progress / $episodes);

            if ($item->rating !== null) {
                $ratings[] = $item->rating;
            }

            if ($item->status !== WatchStatus::Dropped) {
                foreach ($item->media->genres as $genre) {
                    $genreCounts[$genre] = ($genreCounts[$genre] ?? 0) + 1;
                }
            }
        }

        arsort($genreCounts);

        return [
            'total_items' => $items->count(),
            'planned' => $statusCounts[WatchStatus::Planned->value],
            'watching' => $statusCounts[WatchStatus::Watching->value],
            'completed' => $statusCounts[WatchStatus::Completed->value],
            'dropped' => $statusCounts[WatchStatus::Dropped->value],
            'average_rating' => $ratings === []
                ? 0.0
                : round(array_sum($ratings) / count($ratings), 1),
            'watched_episodes' => $watchedEpisodes,
            'watched_minutes' => (int) round($watchedMinutes),
            'favorite_genres' => (object) array_slice($genreCounts, 0, 3, true),
        ];
    }
}
