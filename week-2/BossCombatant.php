<?php

declare(strict_types=1);

require_once __DIR__ . '/Combatant.php';

class BossCombatant extends Combatant
{
    #[Override]
    public function getDisplayName(): string
    {
        return parent::getDisplayName() . ' ★';
    }
}
