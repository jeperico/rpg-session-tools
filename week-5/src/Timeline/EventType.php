<?php

declare(strict_types=1);

namespace App\Timeline;

enum EventType: string
{
    case Combat = 'Combat';
    case Exploration = 'Exploration';
    case Social = 'Social';
    case Puzzle = 'Puzzle';
    case Travel = 'Travel';
}
