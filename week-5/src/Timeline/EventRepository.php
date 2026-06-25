<?php

declare(strict_types=1);

namespace App\Timeline;

class EventRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            goal TEXT NOT NULL DEFAULT \'\',
            conflict TEXT NOT NULL DEFAULT \'\',
            cliffhanger TEXT NOT NULL DEFAULT \'\',
            type TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT \'Planned\',
            scheduled_at TEXT,
            created_by INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (created_by) REFERENCES gm_users(id)
        )');

        $this->pdo->exec('CREATE TABLE IF NOT EXISTS event_prerequisites (
            event_id INTEGER NOT NULL,
            prerequisite_id INTEGER NOT NULL,
            PRIMARY KEY (event_id, prerequisite_id),
            FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
            FOREIGN KEY (prerequisite_id) REFERENCES events(id) ON DELETE CASCADE
        )');
    }

    public function create(array $data, int $userId): array
    {
        $stmt = $this->pdo->prepare('INSERT INTO events (title, description, goal, conflict, cliffhanger, type, status, scheduled_at, created_by) VALUES (:t, :d, :g, :c, :ch, :tp, :s, :sa, :cb)');
        $stmt->execute([
            ':t' => $data['title'],
            ':d' => $data['description'],
            ':g' => $data['goal'] ?? '',
            ':c' => $data['conflict'] ?? '',
            ':ch' => $data['cliffhanger'] ?? '',
            ':tp' => $data['type'],
            ':s' => 'Planned',
            ':sa' => $data['scheduled_at'] ?? null,
            ':cb' => $userId,
        ]);

        $id = (int) $this->pdo->lastInsertId();
        return $this->findById($id);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM events WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        return $row;
    }

    public function findAll(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM events WHERE created_by = :uid');
        $countStmt->execute([':uid' => $userId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare('SELECT * FROM events WHERE created_by = :uid ORDER BY COALESCE(scheduled_at, created_at) ASC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':uid', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
        }

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function updateStatus(int $id, string $status): array
    {
        $stmt = $this->pdo->prepare('UPDATE events SET status = :s WHERE id = :id');
        $stmt->execute([':s' => $status, ':id' => $id]);
        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function findAllByStatus(string $status, int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM events WHERE status = :s AND created_by = :uid');
        $stmt->execute([':s' => $status, ':uid' => $userId]);
        $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
        }
        return $items;
    }

    public function findDependents(int $eventId): array
    {
        $stmt = $this->pdo->prepare('SELECT event_id FROM event_prerequisites WHERE prerequisite_id = :pid');
        $stmt->execute([':pid' => $eventId]);
        return array_map(fn($r) => (int) $r['event_id'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }
}
