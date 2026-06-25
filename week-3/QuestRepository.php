<?php
declare(strict_types=1);

class QuestRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function createUser(string $username, string $passwordHash): int
    {
        $stmt = $this->db->prepare('INSERT INTO gm_users (username, password_hash) VALUES (:username, :hash)');
        $stmt->execute(['username' => $username, 'hash' => $passwordHash]);
        return (int) $this->db->lastInsertId();
    }

    public function findUserByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM gm_users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function createQuest(string $runeCode, string $title, string $description, int $rewardGold, string $dangerLevel, string $location, int $createdBy): array
    {
        $stmt = $this->db->prepare('INSERT INTO quests (rune_code, title, description, reward_gold, danger_level, location, created_by) VALUES (:rune, :title, :desc, :gold, :danger, :loc, :by)');
        $stmt->execute([
            'rune' => $runeCode,
            'title' => $title,
            'desc' => $description,
            'gold' => $rewardGold,
            'danger' => $dangerLevel,
            'loc' => $location,
            'by' => $createdBy,
        ]);
        return $this->findQuestByRune($runeCode);
    }

    public function findAllQuests(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM quests');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findQuestByRune(string $runeCode): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM quests WHERE rune_code = :rune');
        $stmt->execute(['rune' => $runeCode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function incrementAcceptCount(string $runeCode): void
    {
        $stmt = $this->db->prepare('UPDATE quests SET accept_count = accept_count + 1 WHERE rune_code = :rune');
        $stmt->execute(['rune' => $runeCode]);
    }

    public function deleteQuest(string $runeCode): void
    {
        $stmt = $this->db->prepare('DELETE FROM quests WHERE rune_code = :rune');
        $stmt->execute(['rune' => $runeCode]);
    }

    public function runeExists(string $runeCode): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM quests WHERE rune_code = :rune');
        $stmt->execute(['rune' => $runeCode]);
        return $stmt->fetch() !== false;
    }
}
