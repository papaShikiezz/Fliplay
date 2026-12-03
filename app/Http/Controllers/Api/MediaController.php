<?php

namespace App\Http\Controllers\Api;

use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query()->withCount('collectors');

        $query->when($request->filled('search'), function ($builder) use ($request): void {
            $builder->where('title', 'like', '%'.trim((string) $request->input('search')).'%');
        });

        $query->when($request->filled('genre'), function ($builder) use ($request): void {
            $builder->whereJsonContains('genres', (string) $request->input('genre'));
        });

        $query->when($request->filled('type'), function ($builder) use ($request): void {
            $builder->where('type', (string) $request->input('type'));
        });

        $sort = (string) $request->input('sort', '-score');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');
        $allowedSorts = ['title', 'score', 'release_year', 'created_at'];

        if (in_array($column, $allowedSorts, true)) {
            $query->orderBy($column, $direction);
        } else {
            $query->orderByDesc('score');
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 50);

        return MediaResource::collection(
            $query->paginate($perPage)->withQueryString()
        );
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($this->normalizePayload($request->validated()));
        $media->loadCount('collectors');

        return (new MediaResource($media))
            ->additional(['message' => 'Media "'.$media->title.'" berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Media $media): MediaResource
    {
        $media->load('collectors')->loadCount('collectors');

        return new MediaResource($media);
    }

    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $payload = $this->normalizePayload(array_merge(
            $media->only([
                'title',
                'type',
                'genres',
                'score',
                'release_year',
                'synopsis',
                'episodes',
                'episode_duration',
                'duration_minutes',
            ]),
            $request->validated()
        ));

        $media->update($payload);

        return (new MediaResource($media->refresh()->loadCount('collectors')))
            ->additional(['message' => 'Media "'.$media->title.'" berhasil diperbarui.']);
    }

    public function destroy(Media $media): JsonResponse
    {
        $title = $media->title;
        $media->delete();

        return response()->json([
            'message' => 'Media "'.$title.'" berhasil dihapus.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data): array
    {
        $type = $data['type'] instanceof MediaType
            ? $data['type']
            : MediaType::from((string) $data['type']);

        $data['type'] = $type->value;
        $data['genres'] = array_values(array_unique($data['genres']));

        if ($type === MediaType::Anime) {
            $data['episodes'] = (int) ($data['episodes'] ?? 1);
            $data['episode_duration'] = (int) ($data['episode_duration'] ?? 24);
            $data['duration_minutes'] = null;
        } else {
            $data['episodes'] = 1;
            $data['episode_duration'] = null;
            $data['duration_minutes'] = (int) $data['duration_minutes'];
        }

        return $data;
    }
}
