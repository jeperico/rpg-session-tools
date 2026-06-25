<?php

declare(strict_types=1);

namespace App\Repository;

use App\Enum\EventStatus;
use App\Enum\EventType;
use App\Model\CampaignEvent;

class EventRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
        $this->createTables();
    }

    private function createTables(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS gm_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )');

        $this->pdo->exec('CREATE TABLE IF NOT EXISTS events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            goal TEXT NOT NULL DEFAULT \'\',
            conflict TEXT NOT NULL DEFAULT \'\',
            cliffhanger TEXT NOT NULL DEFAULT \'\',
            type TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT \'Planned\',
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            scheduled_at TEXT,
            created_by INTEGER NOT NULL,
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

    public function create(CampaignEvent $event): CampaignEvent
    {
        $stmt = $this->pdo->prepare('INSERT INTO events (title, description, goal, conflict, cliffhanger, type, status, created_at, scheduled_at, created_by)
            VALUES (:title, :description, :goal, :conflict, :cliffhanger, :type, :status, :created_at, :scheduled_at, :created_by)');
        $stmt->execute([
            ':title' => $event->title,
            ':description' => $event->description,
            ':goal' => $event->goal,
            ':conflict' => $event->conflict,
            ':cliffhanger' => $event->cliffhanger,
            ':type' => $event->type->value,
            ':status' => $event->status->value,
            ':created_at' => $event->createdAt,
            ':scheduled_at' => $event->scheduledAt,
            ':created_by' => $event->createdBy,
        ]);

        $event->id = (int) $this->pdo->lastInsertId();

        foreach ($event->prerequisiteIds as $prereqId) {
            $stmt = $this->pdo->prepare('INSERT INTO event_prerequisites (event_id, prerequisite_id) VALUES (:event_id, :prerequisite_id)');
            $stmt->execute([':event_id' => $event->id, ':prerequisite_id' => $prereqId]);
        }

        return $event;
    }

    public function findById(int $id): ?CampaignEvent
    {
        $stmt = $this->pdo->prepare('SELECT * FROM events WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findAll(int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo->query('SELECT COUNT(*) FROM events');
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare('SELECT * FROM events ORDER BY COALESCE(scheduled_at, created_at) ASC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $items = array_map($this->hydrate(...), $stmt->fetchAll(\PDO::FETCH_ASSOC));

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function update(CampaignEvent $event): CampaignEvent
    {
        $stmt = $this->pdo->prepare('UPDATE events SET title = :title, description = :description, goal = :goal, conflict = :conflict, cliffhanger = :cliffhanger, type = :type, status = :status, scheduled_at = :scheduled_at WHERE id = :id');
        $stmt->execute([
            ':title' => $event->title,
            ':description' => $event->description,
            ':goal' => $event->goal,
            ':conflict' => $event->conflict,
            ':cliffhanger' => $event->cliffhanger,
            ':type' => $event->type->value,
            ':status' => $event->status->value,
            ':scheduled_at' => $event->scheduledAt,
            ':id' => $event->id,
        ]);

        // Update prerequisites
        $del = $this->pdo->prepare('DELETE FROM event_prerequisites WHERE event_id = :event_id');
        $del->execute([':event_id' => $event->id]);

        foreach ($event->prerequisiteIds as $prereqId) {
            $ins = $this->pdo->prepare('INSERT INTO event_prerequisites (event_id, prerequisite_id) VALUES (:event_id, :prerequisite_id)');
            $ins->execute([':event_id' => $event->id, ':prerequisite_id' => $prereqId]);
        }

        return $event;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function findPrerequisites(int $eventId): array
    {
        $stmt = $this->pdo->prepare('SELECT prerequisite_id FROM event_prerequisites WHERE event_id = :event_id');
        $stmt->execute([':event_id' => $eventId]);
        return array_map(fn($r) => (int) $r['prerequisite_id'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function findDependents(int $eventId): array
    {
        $stmt = $this->pdo->prepare('SELECT event_id FROM event_prerequisites WHERE prerequisite_id = :prerequisite_id');
        $stmt->execute([':prerequisite_id' => $eventId]);
        return array_map(fn($r) => (int) $r['event_id'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /**
     * @param int[] $ids
     * @return int[]
     */
    public function getResolvedIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("SELECT id FROM events WHERE id IN ($placeholders) AND status = 'Resolved'");
        $stmt->execute($ids);
        return array_map(fn($r) => (int) $r['id'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function findAllByStatus(EventStatus $status): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM events WHERE status = :status');
        $stmt->execute([':status' => $status->value]);
        return array_map($this->hydrate(...), $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    private function hydrate(array $row): CampaignEvent
    {
        $prereqs = $this->findPrerequisites((int) $row['id']);

        return new CampaignEvent(
            id: (int) $row['id'],
            title: $row['title'],
            description: $row['description'],
            goal: $row['goal'],
            conflict: $row['conflict'],
            cliffhanger: $row['cliffhanger'],
            type: EventType::from($row['type']),
            status: EventStatus::from($row['status']),
            createdAt: $row['created_at'],
            scheduledAt: $row['scheduled_at'],
            prerequisiteIds: $prereqs,
            createdBy: (int) $row['created_by'],
        );
    }
}
