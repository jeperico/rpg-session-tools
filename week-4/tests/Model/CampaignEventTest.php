<?php

declare(strict_types=1);

namespace App\Tests\Model;

use App\Enum\EventStatus;
use App\Enum\EventType;
use App\Exception\StateTransitionException;
use App\Exception\ValidationException;
use App\Model\CampaignEvent;
use PHPUnit\Framework\TestCase;

class CampaignEventTest extends TestCase
{
    private function makeEvent(array $overrides = []): CampaignEvent
    {
        return new CampaignEvent(
            id: $overrides['id'] ?? 1,
            title: $overrides['title'] ?? 'Test Event',
            description: $overrides['description'] ?? 'A test event',
            goal: $overrides['goal'] ?? 'Win',
            conflict: $overrides['conflict'] ?? 'Enemy',
            cliffhanger: $overrides['cliffhanger'] ?? 'Suspense',
            type: $overrides['type'] ?? EventType::Combat,
            status: $overrides['status'] ?? EventStatus::Planned,
            createdAt: '2026-01-01 00:00:00',
            scheduledAt: null,
            prerequisiteIds: $overrides['prerequisiteIds'] ?? [],
            createdBy: 1,
        );
    }

    public function testConstructorSetsProperties(): void
    {
        $event = $this->makeEvent();
        $this->assertSame(1, $event->id);
        $this->assertSame('Test Event', $event->title);
        $this->assertSame(EventType::Combat, $event->type);
        $this->assertSame(EventStatus::Planned, $event->status);
    }

    public function testTitleMaxLengthThrows(): void
    {
        $this->expectException(ValidationException::class);
        $this->makeEvent(['title' => str_repeat('a', CampaignEvent::TITLE_MAX_LENGTH + 1)]);
    }

    public function testDescriptionMaxLengthThrows(): void
    {
        $this->expectException(ValidationException::class);
        $this->makeEvent(['description' => str_repeat('a', CampaignEvent::DESC_MAX_LENGTH + 1)]);
    }

    public function testNarrativeFieldMaxLengthThrows(): void
    {
        $this->expectException(ValidationException::class);
        $this->makeEvent(['goal' => str_repeat('a', CampaignEvent::NARRATIVE_MAX_LENGTH + 1)]);
    }

    public function testToArrayStructure(): void
    {
        $event = $this->makeEvent();
        $arr = $event->toArray();

        $this->assertArrayHasKey('id', $arr);
        $this->assertArrayHasKey('title', $arr);
        $this->assertArrayHasKey('description', $arr);
        $this->assertArrayHasKey('goal', $arr);
        $this->assertArrayHasKey('conflict', $arr);
        $this->assertArrayHasKey('cliffhanger', $arr);
        $this->assertArrayHasKey('type', $arr);
        $this->assertArrayHasKey('status', $arr);
        $this->assertArrayHasKey('prerequisite_ids', $arr);
        $this->assertSame('Combat', $arr['type']);
    }

    public function testTypedConstantsExist(): void
    {
        $this->assertSame(200, CampaignEvent::TITLE_MAX_LENGTH);
        $this->assertSame(5000, CampaignEvent::DESC_MAX_LENGTH);
        $this->assertSame(1000, CampaignEvent::NARRATIVE_MAX_LENGTH);
    }

    public function testUpdateStatusValid(): void
    {
        $event = $this->makeEvent(['prerequisiteIds' => [2, 3]]);
        $event->updateStatus(EventStatus::Active, [2, 3]);
        $this->assertSame(EventStatus::Active, $event->status);
    }

    public function testUpdateStatusInvalidThrows(): void
    {
        $event = $this->makeEvent();
        $this->expectException(StateTransitionException::class);
        $event->updateStatus(EventStatus::Resolved);
    }
}
