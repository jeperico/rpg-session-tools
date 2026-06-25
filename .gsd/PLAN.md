# Implement Week 4: Chroniclekeep — Campaign Timeline API

## Objective

Build a full-architecture REST API in PHP 8.3 under `week-4/` with Composer PSR-4 autoloading, PHPUnit tests, SQLite persistence, JWT auth, CampaignEvent CRUD with state machine and prerequisite validation, timeline/critical-path endpoints, and pagination.

## Files to touch

- `week-4/composer.json` — create
- `week-4/phpunit.xml` — create
- `week-4/.env` — create
- `week-4/.env.example` — create
- `week-4/.gitignore` — create
- `week-4/public/index.php` — create
- `week-4/src/Enum/EventType.php` — create
- `week-4/src/Enum/EventStatus.php` — create
- `week-4/src/Exception/ValidationException.php` — create
- `week-4/src/Exception/StateTransitionException.php` — create
- `week-4/src/Exception/NotFoundException.php` — create
- `week-4/src/Model/CampaignEvent.php` — create
- `week-4/src/Repository/EventRepository.php` — create
- `week-4/src/Service/AuthService.php` — create
- `week-4/src/Service/EventService.php` — create
- `week-4/src/Service/TimelineService.php` — create
- `week-4/src/Http/JsonResponse.php` — create
- `week-4/src/Http/Router.php` — create
- `week-4/tests/Enum/EventStatusTest.php` — create
- `week-4/tests/Model/CampaignEventTest.php` — create
- `week-4/tests/Service/EventServiceTest.php` — create
- `week-4/tests/Service/TimelineServiceTest.php` — create

## Steps

### 1. Project scaffolding & config

**File:** `week-4/composer.json`
```
- PSR-4: "App\\" → "src/", "App\\Tests\\" → "tests/"
- require: php >=8.3, vlucas/phpdotenv ^5.6
- require-dev: phpunit/phpunit ^11.0
```

**File:** `week-4/phpunit.xml`
```
- Bootstrap: vendor/autoload.php
- Test directory: tests/
```

**File:** `week-4/.env` / `week-4/.env.example`
```
- DB_PATH, JWT_SECRET, JWT_EXPIRY, APP_DEBUG
```

**File:** `week-4/.gitignore`
```
- vendor/, .env, *.db
```

### 2. Enums

**File:** `week-4/src/Enum/EventType.php`
- Namespace: `App\Enum`
- Backed string enum: Combat, Exploration, Social, Puzzle, Travel

**File:** `week-4/src/Enum/EventStatus.php`
- Namespace: `App\Enum`
- Backed string enum: Planned, Active, Resolved, Retconned, Cancelled
- Method: `canTransitionTo(self $new): bool` — implements state machine
- Transitions: Planned→{Active,Cancelled}, Active→{Resolved,Retconned,Cancelled}, terminals have none

### 3. Exceptions

**File:** `week-4/src/Exception/ValidationException.php`
- Namespace: `App\Exception`
- Extends `\RuntimeException`

**File:** `week-4/src/Exception/StateTransitionException.php`
- Namespace: `App\Exception`
- Extends `\RuntimeException`

**File:** `week-4/src/Exception/NotFoundException.php`
- Namespace: `App\Exception`
- Extends `\RuntimeException`

### 4. Model

**File:** `week-4/src/Model/CampaignEvent.php`
- Namespace: `App\Model`
- Typed constants: `TITLE_MAX_LENGTH = 200`, `DESC_MAX_LENGTH = 5000`, `NARRATIVE_MAX_LENGTH = 1000`
- Properties: id, title, description, goal, conflict, cliffhanger, type, status, createdAt, scheduledAt, prerequisiteIds, createdBy
- Constructor with validation (throws `ValidationException`)
- Methods: `updateStatus(EventStatus $new, array $resolvedPrerequisiteIds = []): void`, `toArray(): array`

### 5. Repository

**File:** `week-4/src/Repository/EventRepository.php`
- Namespace: `App\Repository`
- Constructor: `__construct(PDO $pdo)` — auto-creates tables (events, event_prerequisites, gm_users)
- Methods: `create(CampaignEvent): CampaignEvent`, `findById(int): ?CampaignEvent`, `findAll(int $page, int $perPage): array`, `update(CampaignEvent): CampaignEvent`, `delete(int): bool`, `findPrerequisites(int): array`, `findDependents(int): array`, `getResolvedIds(array): array`, `findAllByStatus(EventStatus): array`
- Pagination via LIMIT/OFFSET + COUNT(*), returns `['items'=>[], 'total'=>int, 'page'=>int, 'per_page'=>int]`
- All queries use prepared statements with named params

### 6. Auth service

**File:** `week-4/src/Service/AuthService.php`
- Namespace: `App\Service`
- Constructor: `__construct(PDO $pdo, string $jwtSecret, int $jwtExpiry)`
- Methods: `register(string $username, string $password): array`, `login(string $username, string $password): string`, `validateToken(string $token): ?array`
- Reuse week-3 JWT pattern (HMAC-SHA256, base64url, manual encode/decode)
- Password hashing: Argon2id
- Auto-creates gm_users table if needed (or rely on EventRepository init)

### 7. Event service

**File:** `week-4/src/Service/EventService.php`
- Namespace: `App\Service`
- Constructor: `__construct(EventRepository $repo)`
- Methods: `create(array $data, int $userId): CampaignEvent`, `update(int $id, array $data, int $userId): CampaignEvent`, `changeStatus(int $id, EventStatus $newStatus, int $userId): CampaignEvent`, `delete(int $id, int $userId): void`
- Validates input arrays, checks ownership on mutations, delegates to model for state transitions
- For changeStatus: if transitioning to Active, verifies all prerequisites are Resolved via repo

### 8. Timeline service

**File:** `week-4/src/Service/TimelineService.php`
- Namespace: `App\Service`
- Constructor: `__construct(EventRepository $repo)`
- Methods: `canActivate(int $eventId): bool`, `getCriticalPath(): array`, `getTimeline(int $page, int $perPage): array`
- `canActivate`: checks all prerequisiteIds are in Resolved status
- `getCriticalPath`: finds non-terminal events that have dependents not yet Resolved (blockers)
- `getTimeline`: chronological paginated list ordered by scheduled_at/created_at

### 9. HTTP layer

**File:** `week-4/src/Http/JsonResponse.php`
- Namespace: `App\Http`
- Static method: `send(array $data = null, ?string $error = null, int $status = 200, ?array $meta = null): never`
- Envelope: `{success: bool, data: mixed, error: ?string, meta: ?object}`

**File:** `week-4/src/Http/Router.php`
- Namespace: `App\Http`
- Methods: `add(string $method, string $pattern, callable $handler): void`, `dispatch(string $method, string $uri): void`
- Pattern matching: `{id}` → `(\d+)`, extracts params, passes to handler
- 404 fallback via JsonResponse

### 10. Entry point (front controller)

**File:** `week-4/public/index.php`
- `declare(strict_types=1)`
- Require autoload, load .env via Dotenv
- Create PDO (SQLite, WAL mode, ERRMODE_EXCEPTION)
- Instantiate: EventRepository, AuthService, EventService, TimelineService, Router
- Register all 10 routes with inline closures/callables:
  - POST /api/register, POST /api/login (no auth)
  - GET/POST /api/events, GET/PUT/DELETE /api/events/{id}, PATCH /api/events/{id}/status (auth required)
  - GET /api/timeline, GET /api/timeline/critical-path (auth required)
- Auth via `getAuthToken()` + `AuthService::validateToken()` in each protected route
- Input validation via `json_validate()` before `json_decode()`
- Exception handling: catch ValidationException→400, NotFoundException→404, StateTransitionException→422

### 11. PHPUnit tests

**File:** `week-4/tests/Enum/EventStatusTest.php`
- Namespace: `App\Tests\Enum`
- `testValidTransitions` with data provider: 5 valid transitions
- `testInvalidTransitions` with data provider: 6 invalid transitions

**File:** `week-4/tests/Model/CampaignEventTest.php`
- Namespace: `App\Tests\Model`
- Tests: constructor sets properties, title max length throws, description max length throws, narrative fields max length throws, toArray structure, typed constants exist, updateStatus valid (Planned→Active with resolved prereqs), updateStatus invalid throws StateTransitionException

**File:** `week-4/tests/Service/EventServiceTest.php`
- Namespace: `App\Tests\Service`
- Uses in-memory SQLite PDO for real repository
- Tests: createValidEvent, createInvalidThrowsValidationException, changeStatusChecksPrerequisites

**File:** `week-4/tests/Service/TimelineServiceTest.php`
- Namespace: `App\Tests\Service`
- Uses in-memory SQLite PDO
- Tests: canActivateWithAllResolved→true, canActivateWithUnresolved→false, canActivateNoPrereqs→true, getCriticalPathReturnsBlockers

## Verification

```bash
# Syntax check all PHP files
find week-4/src week-4/tests week-4/public -name '*.php' -exec php -l {} \;

# Composer validation and install
cd week-4 && composer validate && composer install

# Run PHPUnit
cd week-4 && vendor/bin/phpunit

# Verify strict_types in all files
grep -rL 'declare(strict_types=1)' week-4/src/ week-4/tests/ week-4/public/ && echo "FAIL: missing strict_types" || echo "PASS: all files have strict_types"

# Verify no global state (no global keyword, no define(), no static singleton)
grep -rn 'global \$\|define(\|static.*instance' week-4/src/ week-4/public/ && echo "FAIL: global state found" || echo "PASS: no global state"

# Functional endpoint tests (start server, run curls)
cd week-4 && php -S localhost:8000 -t public/ &
SERVER_PID=$!
sleep 1

# Register + Login
curl -s -X POST http://localhost:8000/api/register -H 'Content-Type: application/json' -d '{"username":"gm1","password":"secret123"}' | grep '"success":true'
TOKEN=$(curl -s -X POST http://localhost:8000/api/login -H 'Content-Type: application/json' -d '{"username":"gm1","password":"secret123"}' | php -r 'echo json_decode(file_get_contents("php://stdin"))->data->token;')

# Create event
curl -s -X POST http://localhost:8000/api/events -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d '{"title":"Dragon Attack","description":"A dragon attacks the village","goal":"Survive","conflict":"Dragon is powerful","cliffhanger":"Dragon retreats to lair","type":"Combat"}' | grep '"success":true'

# List events (paginated)
curl -s "http://localhost:8000/api/events?page=1&per_page=5" -H "Authorization: Bearer $TOKEN" | grep '"success":true'

# Get single event
curl -s http://localhost:8000/api/events/1 -H "Authorization: Bearer $TOKEN" | grep '"success":true'

# Update event
curl -s -X PUT http://localhost:8000/api/events/1 -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d '{"title":"Dragon Attack Updated","description":"Updated desc","goal":"Survive","conflict":"Dragon","cliffhanger":"Lair","type":"Combat"}' | grep '"success":true'

# Invalid state transition (Planned→Resolved should fail with 422)
curl -s -o /dev/null -w "%{http_code}" -X PATCH http://localhost:8000/api/events/1/status -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d '{"status":"Resolved"}' | grep 422

# Valid state transition (Planned→Active)
curl -s -X PATCH http://localhost:8000/api/events/1/status -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d '{"status":"Active"}' | grep '"success":true'

# Timeline
curl -s http://localhost:8000/api/timeline -H "Authorization: Bearer $TOKEN" | grep '"success":true'

# Critical path
curl -s http://localhost:8000/api/timeline/critical-path -H "Authorization: Bearer $TOKEN" | grep '"success":true'

# Auth required (no token → 401)
curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/api/events | grep 401

# Delete event
curl -s -X DELETE http://localhost:8000/api/events/1 -H "Authorization: Bearer $TOKEN" | grep '"success":true'

# Cleanup
kill $SERVER_PID
rm -f week-4/chroniclekeep.db
```

## Rollback

```bash
rm -rf week-4/
```
