<?php

namespace App\Http\Controllers\Api;

use App\Enums\WatchStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\CollectionItem;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RecommendationController extends Controller
{
    public function index(Request $request, User $user): JsonResponse
    {
        $limit = min(max((int) $request->input('limit', 5), 1), 20);

        $collection = $user->collectionItems()->with('media')->get();
        $favoriteGenres = $this->favoriteGenres($collection);
        $normalizedGenres = array_map('strtolower', array_keys($favoriteGenres));

        $recommendations = Media::query()
            ->whereNotIn('id', $collection->pluck('media_id'))
            ->get()
            ->map(function (Media $media) use ($normalizedGenres): array {
                $matchedGenres = array_values(array_filter(
                    $media->genres,
                    fn (string $genre) => in_array(strtolower($genre), $normalizedGenres, true)
                ));

                if ($normalizedGenres === []) {
                    $reason = 'Rating tinggi di katalog FlipPlay';
                } elseif ($matchedGenres === []) {
                    $reason = 'Skor tinggi di katalog FlipPlay';
                } else {
                    $reason = 'Cocok dengan genre favorit: '.implode(', ', $matchedGenres);
                }

                return [
                    'media' => (new MediaResource($media))->resolve(),
                    'match_score' => round($media->score + count($matchedGenres) * 1.5, 2),
                    'reason' => $reason,
                ];
            })
            ->sortByDesc('match_score')
            ->take($limit)
            ->values();

        return response()->json([
            'data' => $recommendations,
            'favorite_genres' => (object) $favoriteGenres,
        ]);
    }

    /**
     * @param  Collection<int, CollectionItem>  $items
     * @return array<string, int>
     */
    private function favoriteGenres(Collection $items): array
    {
        $counts = [];

        foreach ($items as $item) {
            if ($item->status === WatchStatus::Dropped) {
                continue;
            }

            foreach ($item->media->genres as $genre) {
                $counts[$genre] = ($counts[$genre] ?? 0) + 1;
            }
        }

        arsort($counts);

        return array_slice($counts, 0, 3, true);
    }
}
