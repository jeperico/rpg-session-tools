# Chroniclekeep — The Campaign Timeline API

## The Problem

Campaigns are complex webs of events: the party can't storm the lair until they find the key, and they can't find the key until they interrogate the spy. GMs need a way to track these dependencies, know what's blocking progress, and move events through their lifecycle without losing the narrative thread.

## The Solution

Chroniclekeep is a REST API for managing campaign events with a state machine, prerequisite validation, and timeline tracking. Each event carries three narrative fields — **goal**, **conflict**, and **cliffhanger** — so the GM always knows what a scene is about, what creates tension, and what hooks the next session.

Events flow through a state machine:
```
Planned → Active → Resolved
   ↓        ↓         
Cancelled  Retconned   
           Cancelled   
```

An event can't activate until all its prerequisites are resolved. The critical path endpoint shows which events are blocking others.

## Getting Started

**Requirements:** PHP 8.3+

```bash
cd week-4
make install    # installs Composer dependencies
make serve      # starts server on :8081
```

In another terminal:
```bash
make register   # create a GM account
make create-event
make list
make status ID=1 STATUS=Active
```

Run tests:
```bash
make test       # 26 tests, 43 assertions
```

See [API_TESTING.md](API_TESTING.md) for full endpoint documentation.

## API Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/register` | No | Create GM account |
| POST | `/api/login` | No | Get JWT token |
| POST | `/api/events` | Bearer | Create event |
| GET | `/api/events` | Bearer | List events (paginated) |
| GET | `/api/events/{id}` | Bearer | Get single event |
| PUT | `/api/events/{id}` | Bearer | Update event |
| PATCH | `/api/events/{id}/status` | Bearer | Change event status |
| DELETE | `/api/events/{id}` | Bearer | Delete event |
| GET | `/api/timeline` | Bearer | Chronological timeline |
| GET | `/api/timeline/critical-path` | Bearer | Events blocking others |

Response envelope: `{"success": bool, "data": mixed, "error": ?string, "meta": ?object}`

## Project Structure

```
week-4/
├── composer.json            # PSR-4 autoload, phpunit, phpdotenv
├── .env / .env.example      # DB_PATH, JWT_SECRET, APP_DEBUG
├── public/index.php         # Front controller
├── src/
│   ├── Enum/
│   │   ├── EventType.php    # Combat | Exploration | Social | Puzzle | Travel
│   │   └── EventStatus.php  # Planned | Active | Resolved | Retconned | Cancelled
│   ├── Model/
│   │   └── CampaignEvent.php
│   ├── Repository/
│   │   └── EventRepository.php
│   ├── Service/
│   │   ├── AuthService.php
│   │   ├── EventService.php
│   │   └── TimelineService.php
│   ├── Http/
│   │   ├── Router.php
│   │   └── JsonResponse.php
│   └── Exception/
│       ├── ValidationException.php
│       ├── StateTransitionException.php
│       └── NotFoundException.php
└── tests/
    ├── Enum/EventStatusTest.php
    ├── Model/CampaignEventTest.php
    ├── Service/EventServiceTest.php
    └── Service/TimelineServiceTest.php
```

## Code Explanation

### State Machine (`EventStatus.php`)

```php
public function canTransitionTo(self $new): bool
{
    return match ($this) {
        self::Planned => in_array($new, [self::Active, self::Cancelled], true),
        self::Active => in_array($new, [self::Resolved, self::Retconned, self::Cancelled], true),
        self::Resolved, self::Retconned, self::Cancelled => false,
    };
}
```

Terminal states (Resolved, Retconned, Cancelled) can't transition anywhere. Attempting an invalid transition returns 422.

### CampaignEvent Model

Typed class constants enforce validation:
```php
public const int TITLE_MAX_LENGTH = 200;
public const int DESC_MAX_LENGTH = 5000;
public const int NARRATIVE_MAX_LENGTH = 1000;
```

Three narrative fields per event:
- **goal** — what the scene aims to achieve
- **conflict** — the obstacle or tension
- **cliffhanger** — the hook for next session

`updateStatus()` checks both the state machine and prerequisite resolution before allowing activation.

### TimelineService

- `canActivate(int $eventId): bool` — are all prerequisites in `Resolved` status?
- `getCriticalPath(): array` — unresolved events that have dependents waiting on them
- `getTimeline(): array` — chronological list ordered by scheduled/created date

### EventRepository

Full CRUD with pagination:
```
GET /api/events?page=2&per_page=5
→ {"data": [...], "meta": {"page": 2, "per_page": 5, "total": 12}}
```

All queries use prepared statements. SQLite database auto-creates on first run.

### PHPUnit Tests

| Test File | What it covers |
|-----------|---------------|
| `EventStatusTest` | Valid/invalid transitions with data providers |
| `CampaignEventTest` | Constructor validation, typed constants, toArray() |
| `EventServiceTest` | Create valid/invalid, prerequisite checks |
| `TimelineServiceTest` | canActivate, getCriticalPath logic |

## Architecture Concepts

| Concept | Where |
|---------|-------|
| PSR-4 Autoloading | composer.json → `App\` namespace |
| Dependency Injection | Services receive Repository via constructor |
| Typed Class Constants | CampaignEvent (PHP 8.3) |
| State Machine | EventStatus::canTransitionTo() |
| Backed Enums | EventType, EventStatus |
| Custom Exceptions | StateTransition, Validation, NotFound |
| Repository Pattern | EventRepository (PDO + pagination) |
| Response Envelope | JsonResponse with meta support |
| Data Providers | EventStatusTest (PHPUnit) |
| Environment Config | vlucas/phpdotenv |
