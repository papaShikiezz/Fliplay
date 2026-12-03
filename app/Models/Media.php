<?php

namespace App\Models;

use App\Enums\MediaType;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'type',
        'genres',
        'score',
        'release_year',
        'synopsis',
        'episodes',
        'episode_duration',
        'duration_minutes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
            'genres' => 'array',
            'score' => 'float',
            'release_year' => 'integer',
            'episodes' => 'integer',
            'episode_duration' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    public function collectors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collection_items')
            ->withPivot(['status', 'progress', 'rating'])
            ->withTimestamps();
    }

    public function collectionItems(): HasMany
    {
        return $this->hasMany(CollectionItem::class);
    }

    public function totalMinutes(): int
    {
        if ($this->type === MediaType::Anime) {
            return $this->episodes * ($this->episode_duration ?? 24);
        }

        return (int) $this->duration_minutes;
    }

    public function lengthLabel(): string
    {
        if ($this->type === MediaType::Anime) {
            return $this->episodes.' episode';
        }

        return $this->duration_minutes.' menit';
    }
}
