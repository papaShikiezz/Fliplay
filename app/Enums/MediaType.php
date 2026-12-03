<?php

namespace App\Enums;

enum MediaType: string
{
    case Movie = 'movie';
    case Anime = 'anime';

    public function label(): string
    {
        return match ($this) {
            self::Movie => 'Movie',
            self::Anime => 'Anime',
        };
    }
}
