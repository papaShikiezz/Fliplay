<?php

namespace App\Enums;

enum WatchStatus: string
{
    case Planned = 'planned';
    case Watching = 'watching';
    case Completed = 'completed';
    case Dropped = 'dropped';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Rencana',
            self::Watching => 'Sedang ditonton',
            self::Completed => 'Selesai',
            self::Dropped => 'Dihentikan',
        };
    }
}
