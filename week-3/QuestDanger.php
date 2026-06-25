<?php
declare(strict_types=1);

enum QuestDanger: string
{
    case Trivial = 'Trivial';
    case Dangerous = 'Dangerous';
    case Lethal = 'Lethal';
    case Mythic = 'Mythic';

    public static function tryFromName(string $value): ?self
    {
        return self::tryFrom($value);
    }
}
