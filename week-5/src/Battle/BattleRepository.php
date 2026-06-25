<?php

declare(strict_types=1);

namespace App\Battle;

class BattleRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS combatants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            max_hp INTEGER NOT NULL,
            type TEXT NOT NULL,
            speed INTEGER NOT NULL DEFAULT 30,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (user_id) REFERENCES gm_users(id)
        )');

        $this->pdo->exec('CREATE TABLE IF NOT EXISTS battles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            round_number INTEGER NOT NULL DEFAULT 1,
            current_turn INTEGER NOT NULL DEFAULT 0,
            started_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            ended_at TEXT,
            FOREIGN KEY (user_id) REFERENCES gm_users(id)
        )');

        $this->pdo->exec('CREATE TABLE IF NOT EXISTS battle_combatants (
            battle_id INTEGER NOT NULL,
            combatant_id INTEGER NOT NULL,
            initiative INTEGER NOT NULL,
            current_hp INTEGER NOT NULL,
            PRIMARY KEY (battle_id, combatant_id),
            FOREIGN KEY (battle_id) REFERENCES battles(id) ON DELETE CASCADE,
            FOREIGN KEY (combatant_id) REFERENCES combatants(id)
        )');
    }

    public function createCombatant(int $userId, string $name, int $maxHp, CombatantType $type, int $speed): array
    {
        $stmt = $this->pdo->prepare('INSERT INTO combatants (user_id, name, max_hp, type, speed) VALUES (:uid, :n, :hp, :t, :s)');
        $stmt->execute([':uid' => $userId, ':n' => $name, ':hp' => $maxHp, ':t' => $type->value, ':s' => $speed]);

        return ['id' => (int) $this->pdo->lastInsertId(), 'name' => $name, 'max_hp' => $maxHp, 'type' => $type->value, 'speed' => $speed];
    }

    public function listCombatants(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM combatants WHERE user_id = :uid ORDER BY name');
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function createBattle(int $userId, string $name, array $combatants): array
    {
        $stmt = $this->pdo->prepare('INSERT INTO battles (user_id, name) VALUES (:uid, :n)');
        $stmt->execute([':uid' => $userId, ':n' => $name]);
        $battleId = (int) $this->pdo->lastInsertId();

        foreach ($combatants as $c) {
            $hp = $this->getCombatantMaxHp((int) $c['combatant_id']);
            $stmt = $this->pdo->prepare('INSERT INTO battle_combatants (battle_id, combatant_id, initiative, current_hp) VALUES (:bid, :cid, :init, :hp)');
            $stmt->execute([':bid' => $battleId, ':cid' => (int) $c['combatant_id'], ':init' => (int) $c['initiative'], ':hp' => $hp]);
        }

        return $this->getBattle($battleId);
    }

    public function getBattle(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM battles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $battle = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($battle === false) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT bc.*, c.name, c.max_hp, c.type, c.speed FROM battle_combatants bc JOIN combatants c ON c.id = bc.combatant_id WHERE bc.battle_id = :bid ORDER BY bc.initiative DESC');
        $stmt->execute([':bid' => $id]);
        $battle['combatants'] = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $battle['round_number'] = (int) $battle['round_number'];
        $battle['current_turn'] = (int) $battle['current_turn'];
        $battle['id'] = (int) $battle['id'];

        return $battle;
    }

    public function updateBattle(int $id, int $roundNumber, int $currentTurn, ?string $endedAt = null): void
    {
        $stmt = $this->pdo->prepare('UPDATE battles SET round_number = :r, current_turn = :t, ended_at = :e WHERE id = :id');
        $stmt->execute([':r' => $roundNumber, ':t' => $currentTurn, ':e' => $endedAt, ':id' => $id]);
    }

    public function updateCombatantHp(int $battleId, int $combatantId, int $hp): void
    {
        $stmt = $this->pdo->prepare('UPDATE battle_combatants SET current_hp = :hp WHERE battle_id = :bid AND combatant_id = :cid');
        $stmt->execute([':hp' => $hp, ':bid' => $battleId, ':cid' => $combatantId]);
    }

    private function getCombatantMaxHp(int $combatantId): int
    {
        $stmt = $this->pdo->prepare('SELECT max_hp FROM combatants WHERE id = :id');
        $stmt->execute([':id' => $combatantId]);
        return (int) $stmt->fetchColumn();
    }
}
