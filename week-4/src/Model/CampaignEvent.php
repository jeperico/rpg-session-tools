<?php

declare(strict_types=1);

namespace App\Model;

use App\Enum\EventStatus;
use App\Enum\EventType;
use App\Exception\StateTransitionException;
use App\Exception\ValidationException;

class CampaignEvent
{
    public const int TITLE_MAX_LENGTH = 200;
    public const int DESC_MAX_LENGTH = 5000;
    public const int NARRATIVE_MAX_LENGTH = 1000;

    public ?int $id;
    public readonly string $title;
    public readonly string $description;
    public readonly string $goal;
    public readonly string $conflict;
    public readonly string $cliffhanger;
    public readonly EventType $type;
    public EventStatus $status;
    public readonly string $createdAt;
    public readonly ?string $scheduledAt;
    /** @var int[] */
    public readonly array $prerequisiteIds;
    public readonly int $createdBy;

    /**
     * @param int[] $prerequisiteIds
     */
    public function __construct(
        ?int $id,
        string $title,
        string $description,
        string $goal,
        string $conflict,
        string $cliffhanger,
        EventType $type,
        EventStatus $status,
        string $createdAt,
        ?string $scheduledAt,
        array $prerequisiteIds,
        int $createdBy,
    ) {
        if ($title === '' || mb_strlen($title) > self::TITLE_MAX_LENGTH) {
            throw new ValidationException('Title must be 1-' . self::TITLE_MAX_LENGTH . ' characters');
        }
        if ($description === '' || mb_strlen($description) > self::DESC_MAX_LENGTH) {
            throw new ValidationException('Description must be 1-' . self::DESC_MAX_LENGTH . ' characters');
        }
        if (mb_strlen($goal) > self::NARRATIVE_MAX_LENGTH) {
            throw new ValidationException('Goal must be max ' . self::NARRATIVE_MAX_LENGTH . ' characters');
        }
        if (mb_strlen($conflict) > self::NARRATIVE_MAX_LENGTH) {
            throw new ValidationException('Conflict must be max ' . self::NARRATIVE_MAX_LENGTH . ' characters');
        }
        if (mb_strlen($cliffhanger) > self::NARRATIVE_MAX_LENGTH) {
            throw new ValidationException('Cliffhanger must be max ' . self::NARRATIVE_MAX_LENGTH . ' characters');
        }

        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->goal = $goal;
        $this->conflict = $conflict;
        $this->cliffhanger = $cliffhanger;
        $this->type = $type;
        $this->status = $status;
        $this->createdAt = $createdAt;
        $this->scheduledAt = $scheduledAt;
        $this->prerequisiteIds = $prerequisiteIds;
        $this->createdBy = $createdBy;
    }

    /**
     * @param int[] $resolvedPrerequisiteIds
     */
    public function updateStatus(EventStatus $new, array $resolvedPrerequisiteIds = []): void
    {
        if (!$this->status->canTransitionTo($new)) {
            throw new StateTransitionException(
                "Cannot transition from {$this->status->value} to {$new->value}"
            );
        }

        if ($new === EventStatus::Active && $this->prerequisiteIds !== []) {
            foreach ($this->prerequisiteIds as $prereqId) {
                if (!in_array($prereqId, $resolvedPrerequisiteIds, true)) {
                    throw new StateTransitionException(
                        "Prerequisite event #{$prereqId} is not resolved"
                    );
                }
            }
        }

        $this->status = $new;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'goal' => $this->goal,
            'conflict' => $this->conflict,
            'cliffhanger' => $this->cliffhanger,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'created_at' => $this->createdAt,
            'scheduled_at' => $this->scheduledAt,
            'prerequisite_ids' => $this->prerequisiteIds,
            'created_by' => $this->createdBy,
        ];
    }
}
