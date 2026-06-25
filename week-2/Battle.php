<?php

declare(strict_types=1);

require_once __DIR__ . '/Combatant.php';
require_once __DIR__ . '/InvalidTurnException.php';
require_once __DIR__ . '/CombatantAlreadyAddedException.php';

class Battle
{
    public readonly DateTimeImmutable $startedAt;
    private ?DateTimeImmutable $endedAt = null;
    /** @var array<int, array{combatant: Combatant, initiative: int}> */
    private array $combatants = [];
    private int $currentTurnIndex = 0;
    private int $roundNumber = 1;

    public function __construct(public readonly string $name)
    {
        $this->startedAt = new DateTimeImmutable();
    }

    public function addCombatant(Combatant $combatant, int $initiative): void
    {
        foreach ($this->combatants as $entry) {
            if ($entry['combatant']->name === $combatant->name) {
                throw new CombatantAlreadyAddedException("'{$combatant->name}' is already in this battle.");
            }
        }
        $this->combatants[] = ['combatant' => $combatant, 'initiative' => $initiative];
        usort($this->combatants, fn(array $a, array $b) => $b['initiative'] <=> $a['initiative']);
    }

    public function nextTurn(): Combatant
    {
        $count = count($this->combatants);
        $checked = 0;

        while ($checked < $count) {
            $this->currentTurnIndex++;
            if ($this->currentTurnIndex >= $count) {
                $this->currentTurnIndex = 0;
                $this->roundNumber++;
            }
            $checked++;
            if ($this->combatants[$this->currentTurnIndex]['combatant']->isAlive()) {
                return $this->combatants[$this->currentTurnIndex]['combatant'];
            }
        }

        throw new InvalidTurnException('All combatants are dead. The battle is over.');
    }

    public function getCurrentCombatant(): Combatant
    {
        return $this->combatants[$this->currentTurnIndex]['combatant'];
    }

    public function getRoundNumber(): int
    {
        return $this->roundNumber;
    }

    /** @return array<int, array{combatant: Combatant, initiative: int}> */
    public function getCombatants(): array
    {
        return $this->combatants;
    }

    public function end(): void
    {
        $this->endedAt = new DateTimeImmutable();
    }

    public function isEnded(): bool
    {
        return $this->endedAt !== null;
    }

    public function getDuration(): string
    {
        if ($this->endedAt === null) {
            return 'Battle still in progress';
        }
        $diff = $this->startedAt->diff($this->endedAt);
        $parts = [];
        if ($diff->h > 0) {
            $parts[] = $diff->h . 'h';
        }
        if ($diff->i > 0) {
            $parts[] = $diff->i . 'm';
        }
        $parts[] = $diff->s . 's';
        return implode(' ', $parts);
    }
}
