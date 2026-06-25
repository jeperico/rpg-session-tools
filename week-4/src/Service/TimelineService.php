<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\EventStatus;
use App\Repository\EventRepository;

class TimelineService
{
    public function __construct(private readonly EventRepository $repo)
    {
    }

    public function canActivate(int $eventId): bool
    {
        $event = $this->repo->findById($eventId);
        if ($event === null || $event->prerequisiteIds === []) {
            return true;
        }

        $resolvedIds = $this->repo->getResolvedIds($event->prerequisiteIds);
        return count($resolvedIds) === count($event->prerequisiteIds);
    }

    public function getCriticalPath(): array
    {
        $planned = $this->repo->findAllByStatus(EventStatus::Planned);
        $active = $this->repo->findAllByStatus(EventStatus::Active);
        $nonTerminal = array_merge($planned, $active);

        $blockers = [];
        foreach ($nonTerminal as $event) {
            $dependents = $this->repo->findDependents($event->id);
            if ($dependents !== []) {
                $blockers[] = $event->toArray();
            }
        }

        return $blockers;
    }

    public function getTimeline(int $page, int $perPage): array
    {
        return $this->repo->findAll($page, $perPage);
    }
}
