# RPG Session Tools — Full Course Project Roadmap

> **Context:** This document serves as the foundational specification for an AI assistant to plan, scaffold, and develop four progressive projects. Each project builds on the previous week's knowledge, culminating in a full-stack PHP 8.3 application.
> 
> **Language:** PHP 8.3
> **Paradigm:** Procedural → OOP → Web/PDO → Full Architecture (PSR-4, Composer, PHPUnit)
> **Theme:** Tabletop RPG / Medieval Fantasy Online Session Tools

---

## Week 1: Dice Roller CLI

### Name
**Wyrmroll — The Dice Pool Engine**

### Base Description
A single-shot command-line dice roller. The GM runs the script, enters a dice notation via `readline()`, sees the result with individual die values and emoji markers, and the program exits. Simple, fast, no session persistence.

Core features:
- Prompt for dice notation via `readline()` (interactive terminal input)
- Parse notation: `<count>d<faces>[+|-<modifier>]` — count defaults to 1 if omitted (e.g., `d20` = `1d20`)
- Roll dice, show each individual result with 🎯 (crit = max face) and 💀 (fumble = 1) markers
- Display modifier separately and final total
- Exit after one roll; exit with error code on invalid input
- No external dependencies — pure PHP arrays, functions, and control flow

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 CLI |
| Type System | `declare(strict_types=1)` enforced |
| Core Concepts | Arrays (indexed, associative), loops (`for`, `foreach`), string interpolation, basic functions, `readline()` |
| No OOP | Procedural code only — no classes, no objects |
| No Database | No persistence |
| No Web | CLI execution only (`php wyrmroll.php`) |

### Scope Exclusions (deferred or removed)
- No advantage/disadvantage (no `kh`/`kl` syntax)
- No session loop or multi-roll stats tracking
- No `match`-based roll quality classification
- No Heredoc (plain text output with emoji is sufficient)
- No exceptions — validation uses `if` checks + `exit(1)`

### Base Accept Points
- [ ] Prompt user for dice notation via `readline()`
- [ ] Parse `<count>d<faces>[+|-<modifier>]` — count defaults to 1 when omitted
- [ ] Roll the correct number of dice with the correct faces, apply modifier, return individual results + total
- [ ] Output format: `🎲 3d6+2 → [4, 6🎯, 1💀] + 2 = 13` (emoji on crits and fumbles)
- [ ] Handle invalid input with clear error message and `exit(1)` — no exceptions, just `if` validation
- [ ] All functions must declare parameter types and return types; `strict_types` enabled in every file
- [ ] Procedural only — no classes, no objects, no autoloading

---

## Week 2: Initiative Tracker

### Name
**Turnwarden — The Combat Initiative Manager**

### Base Description
An object-oriented initiative tracker for online combat encounters. The GM registers combatants (persisted in memory for the session), creates battles, manually assigns initiative, and advances through turns/rounds. Combatants persist across multiple battles within the same terminal session but are lost on exit.

Core features:
- Menu-driven CLI loop (main menu → battle sub-menu)
- Register combatants with name, HP max, HP current, speed, and type (Player, NPC, Monster, Boss)
- Start a battle: name it, select combatants, assign initiative manually
- Turn control: advance turns, track rounds, skip dead combatants
- Add combatants mid-battle (reinforcements)
- Modify HP during battle (damage/heal) with death auto-detection
- Display battle state: turn order, HP, current combatant, round number
- End battle manually; record start/end timestamps for duration display
- In-memory only — no persistence beyond the running process

### CLI Menu Structure

**Main Menu:**
```
=== TURNWARDEN ===
1. Register Combatant
2. Start Battle
3. List Combatants
4. Exit
```

**Battle Menu:**
```
=== BATTLE: [name] (Round [n]) ===
1. Next Turn
2. Damage Combatant
3. Heal Combatant
4. Add Combatant to Battle
5. Show Battle State
6. End Battle
```

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 CLI |
| Type System | `declare(strict_types=1)` + full property/method typing |
| Core Concepts | Classes, constructor promotion, readonly properties, Enums, inheritance, `#[Override]` attribute, custom exceptions |
| No Database | In-memory arrays only |
| No Web | CLI execution only |
| Testing | Manual CLI testing; PHPUnit introduced in Week 4 |

### Scope Exclusions (deferred or removed)
- No StatusEffect/Condition system (no duration tracking, no traits)
- No Heredoc output (plain text with emoji)
- No file persistence — data lives only while the process runs
- No automatic initiative rolling — GM enters values manually

### Base Accept Points
- [ ] `Combatant` class with constructor promotion: `readonly string $name`, `int $maxHp`, `int $currentHp`, `int $speed`, `CombatantType $type` (Enum)
- [ ] `Combatant` methods: `takeDamage(int $amount): void`, `heal(int $amount): void`, `isAlive(): bool`, `getDisplayName(): string`
- [ ] Enum `CombatantType: Player | NPC | Monster | Boss` — each with `getIcon(): string` method returning an emoji
- [ ] `BossCombatant` subclass (extends `Combatant`) with `#[Override]` on `getDisplayName()` appending "★" to the name
- [ ] `Battle` class with: `readonly string $name`, `array $combatants`, `int $currentTurnIndex`, `int $roundNumber`, `DateTimeImmutable $startedAt`, `?DateTimeImmutable $endedAt`
- [ ] `Battle` methods: `addCombatant(Combatant $c, int $initiative): void`, `sortByInitiative(): void`, `nextTurn(): Combatant` (skips dead), `getCurrentCombatant(): Combatant`, `getRoundNumber(): int`, `end(): void`
- [ ] Custom exception `InvalidTurnException` (extends `RuntimeException`) thrown when attempting to act on a dead combatant
- [ ] Custom exception `CombatantAlreadyAddedException` thrown when adding a duplicate name to the same battle
- [ ] Menu-driven CLI loop: main menu for registration/battle start, battle sub-menu for turn management
- [ ] Combatants persist in a registry array across battles within the same process
- [ ] Initiative assigned manually per combatant when adding to a battle (not auto-rolled)
- [ ] Plain text output with emoji for battle state display (no Heredoc)
- [ ] `started_at` and `ended_at` timestamps displayed on battle end showing duration
- [ ] All classes in logically separated files with `require`; no autoloading yet (introduced in Week 4)

---

## Week 3: Quest Rune Shortener

### Name
**Runebind — The Quest Codex Shortener**

### Base Description
A REST API where Game Masters register, authenticate via JWT, and create quests that receive a short "rune code" (e.g., `A7X9`). Players (unauthenticated) enter the rune to reveal the full quest details. Built with PDO/SQLite, controllers, and Bearer token auth.

Core features:
- GM registration and login returning a JWT token
- Quest CRUD: create (GM only), resolve by rune (public), list (public), delete (GM only)
- Automatic generation of short rune codes (4-6 alphanumeric characters)
- "Accept count" incremented each time a rune is resolved
- Standard JSON response envelope: `{success, data, error}`
- SQLite database with auto-creation of tables on first run
- `json_validate()` (PHP 8.3) on API input
- QuestDanger enum: Trivial | Dangerous | Lethal | Mythic

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 with built-in server (`php -S`) |
| Type System | `declare(strict_types=1)` on all PHP files |
| Database | SQLite via PDO (prepared statements) |
| Auth | JWT Bearer token (manual implementation, no library) |
| API Format | JSON REST with response envelope `{success, data, error}` |
| Security | Argon2id password hashing, token-based auth on protected routes |
| No Framework | Pure PHP — no Laravel, no Symfony |
| No Composer | Manual `require` (Composer introduced in Week 4) |
| No Frontend | API-only, no HTML/CSS |

### File Structure
```
week-3/
├── index.php               (front controller: routes to controllers)
├── config.php              (DB path, JWT secret, constants)
├── Database.php            (singleton PDO/SQLite, auto-creates tables)
├── QuestDanger.php         (enum)
├── QuestRepository.php     (CRUD for quests table)
├── QuestService.php        (business logic: rune generation, validation)
├── AuthService.php         (JWT encode/decode, password hash/verify)
├── controllers/
│   ├── AuthController.php  (POST /register, POST /login)
│   └── QuestController.php (POST /quests, GET /quests, GET /quests/{rune}, DELETE /quests/{rune})
└── helpers.php             (jsonResponse, getAuthToken, etc.)
```

### Scope Exclusions
- No frontend (HTML/CSS) — API only
- No CSRF (not applicable to API)
- No sessions — JWT Bearer token only
- No pagination — simple list
- No quest expiration (`expires_at` removed)
- No Composer — manual require

### Base Accept Points
- [ ] SQLite schema auto-created: `quests` table (`id`, `rune_code` UNIQUE, `title`, `description`, `reward_gold`, `danger_level`, `location`, `created_by`, `accept_count`, `created_at`); `gm_users` table (`id`, `username`, `password_hash`, `created_at`)
- [ ] `Database` singleton with PDO/SQLite: `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`
- [ ] `QuestRepository`: `create()`, `findByRune(): ?array`, `incrementAcceptCount()`, `listAll(): array`, `deleteByRune(): bool`
- [ ] `QuestService`: `generateRune(): string` (unique), `validateQuestData(): array` (returns errors or empty)
- [ ] `AuthService`: `register()`, `login()`, `generateToken()`, `validateToken()` — JWT with HMAC-SHA256, Argon2id for passwords
- [ ] `QuestDanger` enum: `Trivial | Dangerous | Lethal | Mythic`
- [ ] `json_validate()` used on all API input before `json_decode()`
- [ ] Response envelope: `{"success": bool, "data": mixed, "error": ?string}`
- [ ] Protected endpoints require `Authorization: Bearer <token>` header
- [ ] Public endpoints: `GET /quests`, `GET /quests/{rune}` (increments accept_count)
- [ ] GM endpoints: `POST /quests` (create), `DELETE /quests/{rune}` (own quests only)
- [ ] Auth endpoints: `POST /register`, `POST /login` (returns JWT)
- [ ] Proper HTTP status codes: 200, 201, 400, 401, 404, 422
- [ ] Form validation: title required (max 120), description required (max 2000), reward_gold positive int, danger_level valid enum, location max 100
- [ ] All queries use prepared statements
- [ ] Run with `php -S localhost:8000 index.php`

---

## Week 4: Campaign Timeline Tracker API

### Name
**Chroniclekeep — The Campaign Timeline API**

### Base Description
A full-architecture REST API for tracking campaign plot points, events, and session timelines. Game Masters create events with prerequisites, manage their status through a state machine, and ensure timeline integrity (e.g., a boss fight cannot resolve until the key is found). Built with Composer, PSR-4 autoloading, PHPUnit tests, and clean separation of concerns.

Core features:
- CRUD for campaign events with title, description, type, status, prerequisites, and scheduled session
- State machine enforcing valid transitions (e.g., `Planned → Active → Resolved`, cannot skip steps)
- Prerequisite validation: an event cannot be activated until all prerequisites are resolved
- Timeline view: list events in chronological order with status indicators
- Full test coverage for business logic (state transitions, prerequisite checks, validation)
- Environment-based configuration (.env)

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 with Apache/Nginx |
| Type System | `declare(strict_types=1)` everywhere; typed class constants (PHP 8.3) |
| Package Manager | Composer with PSR-4 autoloading |
| Database | MySQL 8.0 via PDO |
| Architecture | Model → Repository → Service → Controller/Router pattern |
| Testing | PHPUnit 11+ with data providers, exception testing, assertions |
| Environment | `vlucas/phpdotenv` for configuration |
| Logging | `monolog/monolog` (optional but recommended) |
| Static Analysis | PHPStan (optional, recommended) |
| API Format | JSON REST with standardized response envelope |
| No Full Framework | Custom Router (built in Week 3, refined here); no Laravel/Symfony |

### Base Accept Points
- [ ] Composer project structure following PSR-4:
  ```
  chroniclekeep/
  ├── composer.json
  ├── .env / .env.example
  ├── public/index.php          # Front controller
  ├── src/
  │   ├── Enum/
  │   │   ├── EventType.php     # Combat | Exploration | Social | Puzzle | Travel
  │   │   └── EventStatus.php   # Planned | Active | Resolved | Retconned | Cancelled
  │   ├── Model/
  │   │   └── CampaignEvent.php # Core entity with typed constants
  │   ├── Repository/
  │   │   └── EventRepository.php
  │   ├── Service/
  │   │   ├── EventService.php      # Business logic & validation
  │   │   └── TimelineService.php   # Prerequisite & ordering logic
  │   ├── Http/
  │   │   ├── Router.php
  │   │   └── JsonResponse.php  # Standardized envelope: {success, data, error, meta}
  │   └── Exception/
  │       ├── ValidationException.php
  │       ├── StateTransitionException.php
  │       └── NotFoundException.php
  └── tests/
      ├── Model/
      │   └── CampaignEventTest.php
      ├── Service/
      │   ├── EventServiceTest.php
      │   └── TimelineServiceTest.php
      └── Repository/
          └── EventRepositoryTest.php (optional, integration)
  ```
- [ ] `EventType` Enum (Backed Enum `string`): `Combat`, `Exploration`, `Social`, `Puzzle`, `Travel` — each with `getIcon(): string` and `getDefaultDuration(): int` (sessions)
- [ ] `EventStatus` Enum (Backed Enum `string`): `Planned`, `Active`, `Resolved`, `Retconned`, `Cancelled` — with `canTransitionTo(self $new): bool` method enforcing the state machine
- [ ] `CampaignEvent` Model:
  - `readonly ?int $id`
  - `string $title` (mutable)
  - `string $description` (mutable)
  - `EventType $type`
  - `EventStatus $status` (mutable, but only via `updateStatus()`)
  - `readonly DateTimeImmutable $createdAt`
  - `?DateTimeImmutable $scheduledAt` (mutable)
  - `array $prerequisiteIds` (mutable, array of int)
  - **Typed class constants (PHP 8.3):** `const int TITLE_MAX_LENGTH = 200;`, `const int DESC_MAX_LENGTH = 5000;`
  - Validation in constructor: title not empty, within max length; description within max length
  - `updateStatus(EventStatus $new, array $resolvedPrerequisiteIds = []): void` — throws `StateTransitionException` if invalid
  - `toArray(): array` for JSON serialization
- [ ] `EventService` with methods: `create(array $data): CampaignEvent`, `update(int $id, array $data): CampaignEvent`, `changeStatus(int $id, EventStatus $new): CampaignEvent`, `delete(int $id): bool`
- [ ] `TimelineService` with methods: `canActivate(int $eventId): bool` (checks all prerequisites are `Resolved`), `getCriticalPath(): array` (events that block others), `getTimeline(): array` (chronologically sorted events with status indicators)
- [ ] `EventRepository` with full PDO CRUD, prepared statements, and pagination on `list()`
- [ ] Custom `StateTransitionException` (extends `RuntimeException`) with message like *"Cannot transition from Planned to Resolved: must pass through Active"*
- [ ] Custom `ValidationException` (extends `InvalidArgumentException`) for input validation failures
- [ ] `#[Override]` attribute on `getSummary()` in a `CombatEvent` subclass (if inheritance extension implemented)
- [ ] Router supporting: `GET /api/events`, `POST /api/events`, `GET /api/events/{id}`, `PUT /api/events/{id}`, `DELETE /api/events/{id}`, `PATCH /api/events/{id}/status`, `GET /api/timeline`, `GET /api/timeline/critical-path`
- [ ] `JsonResponse` helper ensuring all API responses follow: `{"success": bool, "data": mixed, "error": ?string, "meta": ?array}`
- [ ] PHPUnit tests:
  - `CampaignEventTest`: constructor validation, `toArray()` structure, typed constants existence
  - `EventServiceTest`: create with valid data, create with invalid title throws `ValidationException`, status transitions valid and invalid paths
  - `TimelineServiceTest`: `canActivate()` returns false when prerequisites unresolved, returns true when all resolved, `getCriticalPath()` returns blocking events
  - Data providers for multiple transition scenarios (e.g., `Planned→Active→Resolved`, `Planned→Active→Cancelled`, `Planned→Resolved` is invalid)
- [ ] `.env` configuration for DB credentials, app debug mode, and app environment; `.env` in `.gitignore`; `.env.example` committed
- [ ] All external dependencies managed by Composer; autoload regenerated with `composer dump-autoload -o`
- [ ] Entry point `public/index.php` loads `vendor/autoload.php`, initializes `.env`, and dispatches the router
- [ ] No global state; all dependencies injected (Repository into Service, Service into Router handlers via `use` or constructor)

---

## Cross-Cutting Concerns

### Naming Conventions
| Element | Convention | Example |
|---------|-----------|---------|
| Classes | PascalCase | `Combatant`, `CampaignEvent` |
| Methods | camelCase | `takeDamage()`, `getDisplayName()` |
| Properties | camelCase (private) | `$currentHp`, `$prerequisiteIds` |
| Constants | UPPER_SNAKE_CASE | `TITLE_MAX_LENGTH` |
| Enums | PascalCase | `EventStatus`, `CombatantType` |
| Files | Match class name | `CampaignEvent.php` |
| Namespaces | `App\` prefix | `App\Model\CampaignEvent` |

### Fantasy Naming Glossary (Consistent Across Projects)
| Generic Term | Fantasy Equivalent |
|-------------|-------------------|
| User / Account | Adventurer / Guild Member |
| Admin / GM | Guild Master / Chronicler |
| ID / Code | Rune / Sigil |
| Create / Add | Forge / Inscribe |
| Delete / Remove | Banish / Erase |
| Update / Edit | Transmute / Rewrite |
| View / Read | Scry / Reveal |
| List / Index | Codex / Ledger |
| Session (web) | Aura / Presence |
| Log / History | Chronicle / Annals |
| Error / Failure | Shadow / Doom |
| Success / OK | Triumph / Radiance |

### PHP 8.3 Feature Checklist (Across All Weeks)
- [ ] `declare(strict_types=1)` in every PHP file
- [ ] Typed class constants (`const int MAX = 100;`)
- [ ] `json_validate()` before decoding API input
- [ ] `#[Override]` attribute on overridden methods
- [ ] `never` return type on abort/throw functions (where applicable)
- [ ] `match` expressions replacing switch/elseif chains
- [ ] Constructor promotion used consistently
- [ ] Readonly properties for immutable fields
- [ ] Named arguments for clarity in complex constructors
- [ ] Union types (`int|string`) where appropriate
- [ ] Nullsafe operator (`?->`) for optional chaining

---

## Development Notes for AI Assistant

When scaffolding or developing these projects:

1. **Week 1 is procedural** — resist the urge to create classes. Use functions, arrays, and loops. This intentionally builds foundational comfort before OOP.

2. **Week 2 introduces OOP gradually** — start with simple classes, then add Enums, then Traits, then inheritance, then exceptions. Do not dump all concepts at once.

3. **Week 3 is the first web project** — prioritize security (CSRF, sessions, prepared statements) over features. A smaller secure app is better than a larger vulnerable one.

4. **Week 4 is architectural** — enforce strict separation of concerns. The Router should not know about PDO. The Service should not know about HTTP. The Model should not know about JSON.

5. **Testing in Week 4 is mandatory** — every business rule must have a test. Use data providers for state machine transitions. Mock the database for unit tests; use a test database for integration tests.

6. **Consistency across weeks** — reuse fantasy terminology. If Week 3 calls users "Guild Masters", Week 4 should too. This creates a cohesive learning narrative.

7. **Progressive complexity** — each week should feel like a natural evolution. A student should be able to look at Week 4 and see how Week 1's `array_filter` became Week 4's Repository `list()` method with pagination.
