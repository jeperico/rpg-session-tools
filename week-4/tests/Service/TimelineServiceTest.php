<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\EventStatus;
use App\Repository\EventRepository;
use App\Service\EventService;
use App\Service\TimelineService;
use PHPUnit\Framework\TestCase;

class TimelineServiceTest extends TestCase
{
    private TimelineService $timeline;
    private EventService $eventService;
    private EventRepository $repo;

    protected function setUp(): void
    {
        $pdo = new \PDO('sqlite::memory:');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->repo = new EventRepository($pdo);
        $this->eventService = new EventService($this->repo);
        $this->timeline = new TimelineService($this->repo);

        $pdo->exec("INSERT INTO gm_users (username, password_hash) VALUES ('testgm', 'hash')");
    }

    public function testCanActivateWithAllResolved(): void
    {
        $prereq = $this->eventService->create([
            'title' => 'Prereq',
            'description' => 'Prereq event',
            'goal' => '', 'conflict' => '', 'cliffhanger' => '',
            'type' => 'Social',
        ], 1);

        // Move prereq to Resolved
        $this->eventService->changeStatus($prereq->id, EventStatus::Active, 1);
        $this->eventService->changeStatus($prereq->id, EventStatus::Resolved, 1);

        $main = $this->eventService->create([
            'title' => 'Main',
            'description' => 'Main event',
            'goal' => '', 'conflict' => '', 'cliffhanger' => '',
            'type' => 'Combat',
            'prerequisite_ids' => [$prereq->id],
        ], 1);

        $this->assertTrue($this->timeline->canActivate($main->id));
    }

    public function testCanActivateWithUnresolved(): void
    {
        $prereq = $this->eventService->create([
            'title' => 'Prereq',
            'description' => 'Prereq event',
            'goal' => '', 'conflict' => '', 'cliffhanger' => '',
            'type' => 'Social',
        ], 1);

        $main = $this->eventService->create([
            'title' => 'Main',
            'description' => 'Main event',
            'goal' => '', 'conflict' => '', 'cliffhanger' => '',
            'type' => 'Combat',
            'prerequisite_ids' => [$prereq->id],
        ], 1);

        $this->assertFalse($this->timeline->canActivate($main->id));
    }

    public function testCanActivateNoPrereqs(): void
    {
        $event = $this->eventService->create([
            'title' => 'Solo',
            'description' => 'No prereqs',
            'goal' => '', 'conflict' => '', 'cliffhanger' => '',
            'type' => 'Exploration',
        ], 1);

        $this->assertTrue($this->timeline->canActivate($event->id));
    }

    public function testGetCriticalPathReturnsBlockers(): void
    {
        $prereq = $this->eventService->create([
            'title' => 'Blocker',
            'description' => 'Blocks another',
            'goal' => '', 'conflict' => '', 'cliffhanger' => '',
            'type' => 'Social',
        ], 1);

        $this->eventService->create([
            'title' => 'Blocked',
            'description' => 'Depends on blocker',
            'goal' => '', 'conflict' => '', 'cliffhanger' => '',
            'type' => 'Combat',
            'prerequisite_ids' => [$prereq->id],
        ], 1);

        $criticalPath = $this->timeline->getCriticalPath();
        $this->assertCount(1, $criticalPath);
        $this->assertSame('Blocker', $criticalPath[0]['title']);
    }
}
