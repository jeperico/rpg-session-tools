<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\EventStatus;
use App\Exception\StateTransitionException;
use App\Exception\ValidationException;
use App\Repository\EventRepository;
use App\Service\EventService;
use PHPUnit\Framework\TestCase;

class EventServiceTest extends TestCase
{
    private EventService $service;
    private EventRepository $repo;
    private \PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->repo = new EventRepository($this->pdo);
        $this->service = new EventService($this->repo);

        // Create a test user
        $this->pdo->exec("INSERT INTO gm_users (username, password_hash) VALUES ('testgm', 'hash')");
    }

    public function testCreateValidEvent(): void
    {
        $event = $this->service->create([
            'title' => 'Dragon Attack',
            'description' => 'A dragon attacks',
            'goal' => 'Survive',
            'conflict' => 'Dragon',
            'cliffhanger' => 'Retreat',
            'type' => 'Combat',
        ], 1);

        $this->assertSame(1, $event->id);
        $this->assertSame('Dragon Attack', $event->title);
        $this->assertSame(EventStatus::Planned, $event->status);
    }

    public function testCreateInvalidThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        $this->service->create([
            'title' => '',
            'description' => 'desc',
            'type' => 'Combat',
        ], 1);
    }

    public function testChangeStatusChecksPrerequisites(): void
    {
        $prereq = $this->service->create([
            'title' => 'Prereq Event',
            'description' => 'Must resolve first',
            'goal' => '',
            'conflict' => '',
            'cliffhanger' => '',
            'type' => 'Social',
        ], 1);

        $main = $this->service->create([
            'title' => 'Main Event',
            'description' => 'Depends on prereq',
            'goal' => '',
            'conflict' => '',
            'cliffhanger' => '',
            'type' => 'Combat',
            'prerequisite_ids' => [$prereq->id],
        ], 1);

        // Should fail: prereq not resolved
        $this->expectException(StateTransitionException::class);
        $this->service->changeStatus($main->id, EventStatus::Active, 1);
    }
}
