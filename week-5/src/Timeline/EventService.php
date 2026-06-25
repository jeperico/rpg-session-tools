<?php

declare(strict_types=1);

namespace App\Timeline;

class EventService
{
    public function __construct(private readonly EventRepository $repo)
    {
    }

    public function create(array $data, int $userId): array
    {
        $type = EventType::tryFrom($data['type'] ?? '') ?? throw new \InvalidArgumentException('Invalid event type');
        if (empty($data['title'])) {
            throw new \InvalidArgumentException('Title is required');
        }

        return $this->repo->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'goal' => $data['goal'] ?? '',
            'conflict' => $data['conflict'] ?? '',
            'cliffhanger' => $data['cliffhanger'] ?? '',
            'type' => $type->value,
            'scheduled_at' => $data['scheduled_at'] ?? null,
        ], $userId);
    }

    public function changeStatus(int $id, string $newStatusValue, int $userId): array
    {
        $event = $this->repo->findById($id) ?? throw new \InvalidArgumentException('Event not found');

        if ((int) $event['created_by'] !== $userId) {
            throw new \InvalidArgumentException('You do not own this event');
        }

        $currentStatus = EventStatus::from($event['status']);
        $newStatus = EventStatus::tryFrom($newStatusValue) ?? throw new \InvalidArgumentException('Invalid status');

        if (!$currentStatus->canTransitionTo($newStatus)) {
            throw new \InvalidArgumentException("Cannot transition from {$currentStatus->value} to {$newStatus->value}");
        }

        return $this->repo->updateStatus($id, $newStatus->value);
    }

    public function delete(int $id, int $userId): void
    {
        $event = $this->repo->findById($id) ?? throw new \InvalidArgumentException('Event not found');
        if ((int) $event['created_by'] !== $userId) {
            throw new \InvalidArgumentException('You do not own this event');
        }
        $this->repo->delete($id);
    }

    public function getTimeline(int $userId, int $page, int $perPage): array
    {
        return $this->repo->findAll($userId, $page, $perPage);
    }

    public function getCriticalPath(int $userId): array
    {
        $planned = $this->repo->findAllByStatus('Planned', $userId);
        $active = $this->repo->findAllByStatus('Active', $userId);
        $nonTerminal = array_merge($planned, $active);

        $blockers = [];
        foreach ($nonTerminal as $event) {
            $dependents = $this->repo->findDependents($event['id']);
            if ($dependents !== []) {
                $blockers[] = $event;
            }
        }

        return $blockers;
    }
}
