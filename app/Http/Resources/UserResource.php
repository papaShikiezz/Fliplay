<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'collection_count' => $this->whenCounted('collectionItems'),
            'collection' => CollectionItemResource::collection($this->whenLoaded('collectionItems')),
            'added_to_collection_at' => $this->whenPivotLoaded(
                'collection_items',
                fn () => $this->pivot->created_at?->toIso8601String()
            ),
            'watch_status' => $this->whenPivotLoaded(
                'collection_items',
                fn () => $this->pivot->status
            ),
            'watch_progress' => $this->whenPivotLoaded(
                'collection_items',
                fn () => (int) $this->pivot->progress
            ),
            'watch_rating' => $this->whenPivotLoaded(
                'collection_items',
                fn () => $this->pivot->rating === null ? null : (int) $this->pivot->rating
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
