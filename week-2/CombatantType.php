<?php

declare(strict_types=1);

enum CombatantType: string
{
    case Player = 'Player';
    case NPC = 'NPC';
    case Monster = 'Monster';
    case Boss = 'Boss';

    public function getIcon(): string
    {
        return match ($this) {
            self::Player => '⚔️',
            self::NPC => '🧙',
            self::Monster => '👹',
            self::Boss => '💀',
        };
    }
}
