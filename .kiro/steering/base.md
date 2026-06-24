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
A command-line dice rolling utility designed for Game Masters running online RPG sessions. It handles standard polyhedral dice (d4, d6, d8, d10, d12, d20, d100) with support for dice pools, modifiers, and multiple roll modes. The output is formatted for easy copy-paste into Discord, Zoom chat, or VTT platforms.

Core features:
- Roll single dice or dice pools (e.g., `3d6+2`, `2d20kh1` — keep highest)
- Calculate statistics across a roll session (total, average, min, max, criticals, fumbles)
- Support for advantage/disadvantage (roll twice, keep highest/lowest)
- Export formatted results using Heredoc for clean chat integration
- No external dependencies — pure PHP arrays, functions, and control flow

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 CLI |
| Type System | `declare(strict_types=1)` enforced |
| Core Concepts | Arrays (indexed, associative), `match` expressions, loops (`for`, `foreach`), string interpolation, Heredoc/Nowdoc, basic functions |
| No OOP | Procedural code only — no classes, no objects |
| No Database | In-memory arrays only |
| No Web | CLI execution only (`php script.php`) |

### Base Accept Points
- [ ] Accept a dice notation string (e.g., `"3d6+2"`, `"1d20"`, `"2d20kh1"`) and parse it correctly
- [ ] Roll the correct number of dice with the correct faces, apply modifiers, and return each individual result + total
- [ ] Support at least three roll modes: **normal**, **advantage** (keep highest), **disadvantage** (keep lowest)
- [ ] Track a "session" of rolls in an array and calculate: total rolls, average roll, number of critical successes (max value), number of fumbles (1)
- [ ] Format output using Heredoc for clean copy-paste into chat platforms (include emoji indicators for crits/fumbles)
- [ ] Use `match` expressions to classify roll quality (e.g., `Crit`, `Success`, `Mixed`, `Failure`, `Fumble` based on thresholds)
- [ ] Handle invalid input gracefully (e.g., `"abc"`, `"0d6"`, negative dice count) with clear error messages — no exceptions yet, just validation and early returns
- [ ] All functions must declare parameter types and return types; `strict_types` enabled in every file

---

## Week 2: Initiative Tracker

### Name
**Turnwarden — The Combat Initiative Manager**

### Base Description
An object-oriented initiative tracker for online combat encounters. The GM adds combatants, rolls or assigns initiative, and advances through rounds. The system tracks HP, status effects, and turn order — designed to be screen-shared or read aloud during Discord/Zoom sessions.

Core features:
- Add combatants with name, initiative score, max HP, and type (Player, NPC, Monster, Boss)
- Sort combatants by initiative (descending) with tie-breaker rules
- Advance turns and rounds, tracking elapsed time
- Apply status effects (Stunned, Prone, Poisoned, etc.) with automatic duration countdown
- Modify HP and auto-detect death (0 HP) or unconsciousness
- Display a clean, formatted battle state for screen sharing

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 CLI |
| Type System | `declare(strict_types=1)` + full property/method typing |
| Core Concepts | Classes, constructor promotion, readonly properties, Enums, Traits, inheritance, `#[Override]` attribute, custom exceptions |
| No Database | In-memory arrays only (persistence added in Week 3+) |
| No Web | CLI execution only |
| Testing | Manual CLI testing; PHPUnit introduced in Week 4 |

### Base Accept Points
- [ ] `Combatant` class with constructor promotion: `readonly string $name`, `int $initiative`, `int $maxHp`, `int $currentHp`, `CombatantType $type` (Enum), `StatusEffect $status` (Enum, default `Normal`)
- [ ] Enum `CombatantType: Player | NPC | Monster | Boss` — each with a `getIcon(): string` method returning an emoji or symbol
- [ ] Enum `StatusEffect: Normal | Prone | Stunned | Poisoned | Dead | Unconscious` — each with `getDuration(): int` (0 for permanent) and `getDescription(): string`
- [ ] Trait `HasConditions` added to `Combatant` — private array `$conditions`, methods `addCondition(Condition $c)`, `tickConditions(): void` (decrements durations, removes expired), `getActiveConditions(): array`
- [ ] `Condition` class or Enum with `name`, `durationInRounds`, and `effect` (e.g., "-2 AC", "lose 2 HP per round")
- [ ] `CombatRound` class managing an array of `Combatant` objects: `addCombatant()`, `sortByInitiative()`, `nextTurn()`, `getCurrentTurn(): Combatant`, `getRoundNumber(): int`
- [ ] `#[Override]` attribute on `getDisplayName()` in a `BossCombatant` subclass (extends `Combatant`) that appends "★" to the name
- [ ] Custom exception `InvalidTurnException` (extends `RuntimeException`) thrown when attempting to act on a dead combatant's turn
- [ ] Custom exception `CombatantAlreadyAddedException` thrown when adding a duplicate name to the same encounter
- [ ] `Combatant` methods: `takeDamage(int $amount): void`, `heal(int $amount): void`, `isAlive(): bool`, `isConscious(): bool` — with validation (e.g., heal cannot exceed max HP)
- [ ] Formatted output using Heredoc showing: current round, active combatant, initiative order (with HP bars), active conditions, and recent events log
- [ ] All classes in a single file or logically separated files with `require`; no autoloading yet (introduced in Week 4)

---

## Week 3: Quest Rune Shortener

### Name
**Runebind — The Quest Codex Shortener**

### Base Description
A web application where Game Masters post quest descriptions and receive a short "rune code" (e.g., `A7X9`). Players enter the rune to reveal the full quest details — reward, danger level, location, and requirements. Built with PDO, sessions, and a REST API, styled with a medieval fantasy aesthetic.

Core features:
- Web form for GMs to submit quests (CSRF-protected, session-authenticated)
- Automatic generation of short rune codes (4-6 alphanumeric characters)
- Quest resolution page: enter rune → see full quest
- "Adventurer accepted" counter (tracks how many times a quest was viewed/claimed)
- REST API for programmatic access (create quest, resolve rune, list recent)
- Pagination for the GM's quest history
- Secure session management for GM login

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 with Apache/Nginx |
| Type System | `declare(strict_types=1)` on all PHP files |
| Database | MySQL 8.0 via PDO (prepared statements, transactions) |
| Web Server | Apache (via Docker or local) |
| Frontend | Plain HTML + CSS (medieval fantasy styling) |
| API | JSON REST endpoints with proper HTTP status codes |
| Security | CSRF tokens, session hardening (httponly, secure, samesite), password hashing (Argon2id) |
| No Framework | Pure PHP — no Laravel, no Symfony |
| No Composer | Manual `require` for now (Composer introduced in Week 4) |

### Base Accept Points
- [ ] MySQL schema: `quests` table (`id`, `rune_code` UNIQUE, `title`, `description`, `reward_gold`, `danger_level`, `location`, `created_by`, `accept_count`, `created_at`, `expires_at`); `gm_users` table (`id`, `username`, `password_hash`, `created_at`)
- [ ] `Database` singleton class with PDO connection using `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`, `PDO::ATTR_EMULATE_PREPARES => false`
- [ ] `QuestRepository` class with full CRUD: `create()`, `findByRune(string $rune): ?array`, `incrementAcceptCount(string $rune): bool`, `listRecent(int $page, int $perPage): array`, `deleteByRune(string $rune): bool`
- [ ] `QuestService` class handling business logic: `generateRune(): string` (ensures uniqueness), `validateQuestData(array $data): array` (returns error array or empty), `resolveRune(string $rune): ?array`
- [ ] GM registration and login with `password_hash()` (Argon2id) and `password_verify()`
- [ ] Session configuration: `session.cookie_httponly=1`, `session.cookie_secure=1`, `session.cookie_samesite=Lax`, `session.use_strict_mode=1`, `session_regenerate_id(true)` on login
- [ ] CSRF token generation and validation on all state-changing forms
- [ ] Web routes: `GET /` (quest resolver form), `POST /resolve` (show quest), `GET /gm/login`, `POST /gm/login`, `GET /gm/dashboard` (quest list with pagination), `GET /gm/quest/new`, `POST /gm/quest/create`, `POST /gm/quest/delete`
- [ ] REST API routes: `POST /api/quests` (create, returns 201), `GET /api/quests/{rune}` (resolve, returns 200 or 404), `GET /api/quests` (list with pagination), `DELETE /api/quests/{rune}` (GM only, returns 200 or 403)
- [ ] `json_validate()` (PHP 8.3) used on API input before `json_decode()`
- [ ] Proper HTTP status codes: 200, 201, 400, 403, 404, 422, 500
- [ ] Form validation: title required (max 120 chars), description required (max 2000), reward_gold as positive int, danger_level as Enum string (Trivial, Dangerous, Lethal, Mythic), location max 100 chars
- [ ] Danger level as PHP Enum: `QuestDanger: Trivial | Dangerous | Lethal | Mythic` with `getColor(): string` for UI styling
- [ ] Medieval fantasy CSS styling: parchment backgrounds, rune-like fonts, gold/brown color palette, decorative borders
- [ ] All database queries use prepared statements; no string concatenation in SQL
- [ ] Transaction used when creating a quest + logging the creation event (if audit table added)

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
