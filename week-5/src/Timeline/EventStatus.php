<?php

declare(strict_types=1);

namespace App\Timeline;

enum EventStatus: string
{
    case Planned = 'Planned';
    case Active = 'Active';
    case Resolved = 'Resolved';
    case Retconned = 'Retconned';
    case Cancelled = 'Cancelled';

    public function canTransitionTo(self $new): bool
    {
        return match ($this) {
            self::Planned => in_array($new, [self::Active, self::Cancelled], true),
            self::Active => in_array($new, [self::Resolved, self::Retconned, self::Cancelled], true),
            self::Resolved, self::Retconned, self::Cancelled => false,
        };
    }
}
