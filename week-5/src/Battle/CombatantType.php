<?php

declare(strict_types=1);

namespace App\Battle;

enum CombatantType: string
{
    case Player = 'Player';
    case Monster = 'Monster';
    case NPC = 'NPC';
    case Boss = 'Boss';

    public function getIcon(): string
    {
        return match ($this) {
            self::Player => '⚔️',
            self::Monster => '👹',
            self::NPC => '🧙',
            self::Boss => '💀',
        };
    }
}
