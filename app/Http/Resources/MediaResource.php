<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'genres' => $this->genres,
            'score' => (float) $this->score,
            'release_year' => $this->release_year,
            'synopsis' => $this->synopsis,
            'episodes' => $this->episodes,
            'episode_duration' => $this->episode_duration,
            'duration_minutes' => $this->duration_minutes,
            'total_minutes' => $this->totalMinutes(),
            'length_label' => $this->lengthLabel(),
            'collectors_count' => $this->whenCounted('collectors'),
            'collectors' => UserResource::collection($this->whenLoaded('collectors')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
