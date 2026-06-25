<?php

declare(strict_types=1);

require_once __DIR__ . '/CombatantType.php';

class Combatant
{
    public function __construct(
        public readonly string $name,
        public readonly int $maxHp,
        public int $currentHp,
        public int $speed,
        public CombatantType $type,
    ) {}

    public function takeDamage(int $amount): void
    {
        $this->currentHp = max(0, $this->currentHp - $amount);
    }

    public function heal(int $amount): void
    {
        $this->currentHp = min($this->maxHp, $this->currentHp + $amount);
    }

    public function isAlive(): bool
    {
        return $this->currentHp > 0;
    }

    public function getDisplayName(): string
    {
        return $this->type->getIcon() . ' ' . $this->name;
    }
}
