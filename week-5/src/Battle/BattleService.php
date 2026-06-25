<?php

declare(strict_types=1);

namespace App\Battle;

class BattleService
{
    public function __construct(private readonly BattleRepository $repo)
    {
    }

    public function registerCombatant(int $userId, string $name, int $maxHp, string $type, int $speed): array
    {
        $combatantType = CombatantType::tryFrom($type) ?? throw new \InvalidArgumentException('Invalid combatant type');
        if ($name === '' || $maxHp <= 0) {
            throw new \InvalidArgumentException('Name required, max_hp must be > 0');
        }
        return $this->repo->createCombatant($userId, $name, $maxHp, $combatantType, $speed);
    }

    public function listCombatants(int $userId): array
    {
        return $this->repo->listCombatants($userId);
    }

    public function startBattle(int $userId, string $name, array $combatants): array
    {
        if ($name === '' || $combatants === []) {
            throw new \InvalidArgumentException('Battle name and at least one combatant required');
        }
        return $this->repo->createBattle($userId, $name, $combatants);
    }

    public function getBattle(int $id): array
    {
        return $this->repo->getBattle($id) ?? throw new \InvalidArgumentException('Battle not found');
    }

    public function advanceTurn(int $battleId): array
    {
        $battle = $this->getBattle($battleId);
        if ($battle['ended_at'] !== null) {
            throw new \InvalidArgumentException('Battle already ended');
        }

        $combatants = $battle['combatants'];
        $total = count($combatants);
        $nextTurn = $battle['current_turn'] + 1;
        $round = $battle['round_number'];

        // Skip dead combatants
        $attempts = 0;
        while ($attempts < $total) {
            if ($nextTurn >= $total) {
                $nextTurn = 0;
                $round++;
            }
            if ((int) $combatants[$nextTurn]['current_hp'] > 0) {
                break;
            }
            $nextTurn++;
            $attempts++;
        }

        if ($nextTurn >= $total) {
            $nextTurn = 0;
            $round++;
        }

        $this->repo->updateBattle($battleId, $round, $nextTurn);
        return $this->getBattle($battleId);
    }

    public function damage(int $battleId, int $combatantId, int $amount): array
    {
        $battle = $this->getBattle($battleId);
        if ($battle['ended_at'] !== null) {
            throw new \InvalidArgumentException('Battle already ended');
        }

        foreach ($battle['combatants'] as $c) {
            if ((int) $c['combatant_id'] === $combatantId) {
                $newHp = max(0, (int) $c['current_hp'] - $amount);
                $this->repo->updateCombatantHp($battleId, $combatantId, $newHp);
                return $this->getBattle($battleId);
            }
        }
        throw new \InvalidArgumentException('Combatant not in this battle');
    }

    public function heal(int $battleId, int $combatantId, int $amount): array
    {
        $battle = $this->getBattle($battleId);
        if ($battle['ended_at'] !== null) {
            throw new \InvalidArgumentException('Battle already ended');
        }

        foreach ($battle['combatants'] as $c) {
            if ((int) $c['combatant_id'] === $combatantId) {
                $newHp = min((int) $c['max_hp'], (int) $c['current_hp'] + $amount);
                $this->repo->updateCombatantHp($battleId, $combatantId, $newHp);
                return $this->getBattle($battleId);
            }
        }
        throw new \InvalidArgumentException('Combatant not in this battle');
    }

    public function endBattle(int $battleId): array
    {
        $battle = $this->getBattle($battleId);
        if ($battle['ended_at'] !== null) {
            throw new \InvalidArgumentException('Battle already ended');
        }

        $this->repo->updateBattle($battleId, $battle['round_number'], $battle['current_turn'], date('Y-m-d H:i:s'));
        return $this->getBattle($battleId);
    }
}
