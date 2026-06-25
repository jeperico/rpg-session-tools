<?php

declare(strict_types=1);

namespace App\Quest;

class QuestRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS quests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            rune_code TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            reward_gold INTEGER NOT NULL,
            danger_level TEXT NOT NULL,
            location TEXT NOT NULL,
            created_by INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (created_by) REFERENCES gm_users(id)
        )');
    }

    public function create(string $runeCode, string $title, string $description, int $rewardGold, string $dangerLevel, string $location, int $createdBy): array
    {
        $stmt = $this->pdo->prepare('INSERT INTO quests (rune_code, title, description, reward_gold, danger_level, location, created_by) VALUES (:r, :t, :d, :g, :dl, :l, :cb)');
        $stmt->execute([':r' => $runeCode, ':t' => $title, ':d' => $description, ':g' => $rewardGold, ':dl' => $dangerLevel, ':l' => $location, ':cb' => $createdBy]);
        return $this->findByRune($runeCode);
    }

    public function findAll(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM quests WHERE created_by = :uid ORDER BY created_at DESC');
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function findByRune(string $runeCode): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM quests WHERE rune_code = :r');
        $stmt->execute([':r' => $runeCode]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function delete(string $runeCode): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM quests WHERE rune_code = :r');
        $stmt->execute([':r' => $runeCode]);
        return $stmt->rowCount() > 0;
    }

    public function runeExists(string $runeCode): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM quests WHERE rune_code = :r');
        $stmt->execute([':r' => $runeCode]);
        return $stmt->fetch() !== false;
    }
}
