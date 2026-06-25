<?php

declare(strict_types=1);

namespace App\Dice;

class DiceRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS dice_rolls (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            notation TEXT NOT NULL,
            results TEXT NOT NULL,
            modifier INTEGER NOT NULL DEFAULT 0,
            total INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (user_id) REFERENCES gm_users(id)
        )');
    }

    public function save(int $userId, string $notation, array $results, int $modifier, int $total): array
    {
        $stmt = $this->pdo->prepare('INSERT INTO dice_rolls (user_id, notation, results, modifier, total) VALUES (:uid, :n, :r, :m, :t)');
        $stmt->execute([
            ':uid' => $userId,
            ':n' => $notation,
            ':r' => json_encode($results),
            ':m' => $modifier,
            ':t' => $total,
        ]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'notation' => $notation,
            'results' => $results,
            'modifier' => $modifier,
            'total' => $total,
        ];
    }

    public function getHistory(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM dice_rolls WHERE user_id = :uid ORDER BY created_at DESC LIMIT 50');
        $stmt->execute([':uid' => $userId]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return array_map(fn(array $r) => [
            'id' => (int) $r['id'],
            'notation' => $r['notation'],
            'results' => json_decode($r['results'], true),
            'modifier' => (int) $r['modifier'],
            'total' => (int) $r['total'],
            'created_at' => $r['created_at'],
        ], $rows);
    }
}
