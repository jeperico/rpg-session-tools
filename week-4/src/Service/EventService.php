<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\EventStatus;
use App\Enum\EventType;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Model\CampaignEvent;
use App\Repository\EventRepository;

class EventService
{
    public function __construct(private readonly EventRepository $repo)
    {
    }

    public function create(array $data, int $userId): CampaignEvent
    {
        $type = EventType::tryFrom($data['type'] ?? '') ?? throw new ValidationException('Invalid event type');

        $event = new CampaignEvent(
            id: null,
            title: $data['title'] ?? '',
            description: $data['description'] ?? '',
            goal: $data['goal'] ?? '',
            conflict: $data['conflict'] ?? '',
            cliffhanger: $data['cliffhanger'] ?? '',
            type: $type,
            status: EventStatus::Planned,
            createdAt: date('Y-m-d H:i:s'),
            scheduledAt: $data['scheduled_at'] ?? null,
            prerequisiteIds: array_map(intval(...), $data['prerequisite_ids'] ?? []),
            createdBy: $userId,
        );

        return $this->repo->create($event);
    }

    public function update(int $id, array $data, int $userId): CampaignEvent
    {
        $existing = $this->repo->findById($id) ?? throw new NotFoundException("Event #$id not found");

        if ($existing->createdBy !== $userId) {
            throw new ValidationException('You do not own this event');
        }

        $type = EventType::tryFrom($data['type'] ?? '') ?? throw new ValidationException('Invalid event type');

        $updated = new CampaignEvent(
            id: $existing->id,
            title: $data['title'] ?? $existing->title,
            description: $data['description'] ?? $existing->description,
            goal: $data['goal'] ?? $existing->goal,
            conflict: $data['conflict'] ?? $existing->conflict,
            cliffhanger: $data['cliffhanger'] ?? $existing->cliffhanger,
            type: $type,
            status: $existing->status,
            createdAt: $existing->createdAt,
            scheduledAt: $data['scheduled_at'] ?? $existing->scheduledAt,
            prerequisiteIds: array_map(intval(...), $data['prerequisite_ids'] ?? $existing->prerequisiteIds),
            createdBy: $existing->createdBy,
        );

        return $this->repo->update($updated);
    }

    public function changeStatus(int $id, EventStatus $newStatus, int $userId): CampaignEvent
    {
        $event = $this->repo->findById($id) ?? throw new NotFoundException("Event #$id not found");

        if ($event->createdBy !== $userId) {
            throw new ValidationException('You do not own this event');
        }

        $resolvedIds = [];
        if ($newStatus === EventStatus::Active && $event->prerequisiteIds !== []) {
            $resolvedIds = $this->repo->getResolvedIds($event->prerequisiteIds);
        }

        $event->updateStatus($newStatus, $resolvedIds);

        return $this->repo->update($event);
    }

    public function delete(int $id, int $userId): void
    {
        $event = $this->repo->findById($id) ?? throw new NotFoundException("Event #$id not found");

        if ($event->createdBy !== $userId) {
            throw new ValidationException('You do not own this event');
        }

        $this->repo->delete($id);
    }
}
