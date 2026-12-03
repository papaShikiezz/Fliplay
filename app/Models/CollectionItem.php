<?php

namespace App\Models;

use App\Enums\WatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class CollectionItem extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'media_id',
        'status',
        'progress',
        'rating',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WatchStatus::class,
            'progress' => 'integer',
            'rating' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function markStatus(WatchStatus $status): void
    {
        $this->status = $status;

        if ($status === WatchStatus::Completed) {
            $this->progress = $this->media->episodes;
        } elseif ($status === WatchStatus::Planned) {
            $this->progress = 0;
        }
    }

    public function updateProgress(int $watchedEpisodes): void
    {
        $maximum = $this->media->episodes;
        $this->progress = max(0, min($watchedEpisodes, $maximum));

        if ($this->progress >= $maximum) {
            $this->status = WatchStatus::Completed;
        } elseif ($this->progress > 0 && $this->status === WatchStatus::Planned) {
            $this->status = WatchStatus::Watching;
        }
    }

    public function setRating(?int $rating): void
    {
        if ($rating !== null && ($rating < 1 || $rating > 10)) {
            throw new InvalidArgumentException('Rating harus berada di antara 1 dan 10.');
        }

        $this->rating = $rating;
    }

    public function progressLabel(): string
    {
        return $this->progress.'/'.$this->media->episodes;
    }
}
