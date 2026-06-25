<?php

declare(strict_types=1);

namespace App\Tests\Enum;

use App\Enum\EventStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EventStatusTest extends TestCase
{
    public static function validTransitionsProvider(): array
    {
        return [
            'Planned→Active' => [EventStatus::Planned, EventStatus::Active],
            'Planned→Cancelled' => [EventStatus::Planned, EventStatus::Cancelled],
            'Active→Resolved' => [EventStatus::Active, EventStatus::Resolved],
            'Active→Retconned' => [EventStatus::Active, EventStatus::Retconned],
            'Active→Cancelled' => [EventStatus::Active, EventStatus::Cancelled],
        ];
    }

    public static function invalidTransitionsProvider(): array
    {
        return [
            'Planned→Resolved' => [EventStatus::Planned, EventStatus::Resolved],
            'Planned→Retconned' => [EventStatus::Planned, EventStatus::Retconned],
            'Active→Planned' => [EventStatus::Active, EventStatus::Planned],
            'Resolved→Active' => [EventStatus::Resolved, EventStatus::Active],
            'Retconned→Planned' => [EventStatus::Retconned, EventStatus::Planned],
            'Cancelled→Active' => [EventStatus::Cancelled, EventStatus::Active],
        ];
    }

    #[DataProvider('validTransitionsProvider')]
    public function testValidTransitions(EventStatus $from, EventStatus $to): void
    {
        $this->assertTrue($from->canTransitionTo($to));
    }

    #[DataProvider('invalidTransitionsProvider')]
    public function testInvalidTransitions(EventStatus $from, EventStatus $to): void
    {
        $this->assertFalse($from->canTransitionTo($to));
    }
}
