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
- Each event has three narrative fields: **goal** (what the scene aims to achieve), **conflict** (the obstacle or tension), **cliffhanger** (the hook for next session)
- State machine enforcing valid transitions (e.g., `Planned → Active → Resolved`, cannot skip steps)
- Prerequisite validation: an event cannot be activated until all prerequisites are resolved
- Timeline view: list events in chronological order with status indicators
- Critical path: identify events that block others
- Unit test coverage for business logic (state transitions, prerequisite checks, validation)
- Environment-based configuration (.env)
- JWT Bearer auth (reused from Week 3)

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 with built-in server (`php -S`) |
| Type System | `declare(strict_types=1)` everywhere; typed class constants (PHP 8.3) |
| Package Manager | Composer with PSR-4 autoloading |
| Database | SQLite via PDO (prepared statements) |
| Architecture | Model → Repository → Service → Controller/Router pattern |
| Testing | PHPUnit 11+ with data providers, exception testing |
| Environment | `vlucas/phpdotenv` for configuration |
| Auth | JWT Bearer token (same pattern as Week 3) |
| API Format | JSON REST with standardized response envelope |
| No Full Framework | Custom Router; no Laravel/Symfony |

### Base Accept Points
- [ ] Composer project structure following PSR-4:
  ```
  week-4/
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
  │   │   ├── TimelineService.php   # Prerequisite & ordering logic
  │   │   └── AuthService.php       # JWT encode/decode (reused pattern)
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
      └── Enum/
          └── EventStatusTest.php
  ```
- [ ] `EventType` Enum (Backed string): `Combat`, `Exploration`, `Social`, `Puzzle`, `Travel` — each with `getIcon(): string` and `getDefaultDuration(): int` (sessions)
- [ ] `EventStatus` Enum (Backed string): `Planned`, `Active`, `Resolved`, `Retconned`, `Cancelled` — with `canTransitionTo(self $new): bool` enforcing state machine
- [ ] `CampaignEvent` Model:
  - `readonly ?int $id`
  - `string $title`, `string $description` (mutable)
  - `string $goal`, `string $conflict`, `string $cliffhanger` (three narrative fields)
  - `EventType $type`, `EventStatus $status` (mutable via `updateStatus()`)
  - `readonly DateTimeImmutable $createdAt`, `?DateTimeImmutable $scheduledAt`
  - `array $prerequisiteIds` (array of int)
  - **Typed class constants:** `const int TITLE_MAX_LENGTH = 200;`, `const int DESC_MAX_LENGTH = 5000;`, `const int NARRATIVE_MAX_LENGTH = 1000;`
  - Validation in constructor
  - `updateStatus(EventStatus $new, array $resolvedPrerequisiteIds = []): void` — throws `StateTransitionException`
  - `toArray(): array`
- [ ] `EventService`: `create()`, `update()`, `changeStatus()`, `delete()`
- [ ] `TimelineService`: `canActivate(int $eventId): bool`, `getCriticalPath(): array`, `getTimeline(): array`
- [ ] `EventRepository`: full PDO CRUD with prepared statements and pagination on `list()`
- [ ] Custom exceptions: `StateTransitionException`, `ValidationException`, `NotFoundException`
- [ ] Router: `GET /api/events`, `POST /api/events`, `GET /api/events/{id}`, `PUT /api/events/{id}`, `DELETE /api/events/{id}`, `PATCH /api/events/{id}/status`, `GET /api/timeline`, `GET /api/timeline/critical-path`
- [ ] Auth: `POST /api/register`, `POST /api/login` — JWT Bearer on all event mutation endpoints
- [ ] `JsonResponse`: `{"success": bool, "data": mixed, "error": ?string, "meta": ?array}`
- [ ] PHPUnit tests (unit only):
  - `CampaignEventTest`: constructor validation, `toArray()`, typed constants
  - `EventStatusTest`: valid transitions, invalid transitions (data providers)
  - `EventServiceTest`: create valid, create invalid throws `ValidationException`
  - `TimelineServiceTest`: `canActivate()` with unresolved/resolved prerequisites, `getCriticalPath()`
- [ ] `.env` config (DB path, JWT secret, debug); `.env.example` committed; `.env` in `.gitignore`
- [ ] Entry point loads `vendor/autoload.php`, inits `.env`, dispatches router
- [ ] No global state; dependency injection throughout

---

## Week 5: Unified Session Toolkit (Capstone)

### Name
**Guildmaster — The Complete Session Toolkit**

### Base Description
A capstone project that unifies all four previous weeks into a single application. One tabbed interface brings together dice rolling, combat tracking, quest management, and campaign timeline planning — all under shared authentication and a shared database. The frontend is a single-page HTML app with vanilla JavaScript and a medieval fantasy theme. The backend is one Composer PSR-4 API serving all features.

Core features:
- Single-page interface with branded tabs: **Wyrmroll** (dice), **Turnwarden** (battle), **Runebind** (quests), **Chroniclekeep** (timeline)
- Dice roller with persistent roll history (stored in DB)
- Battle tracker: register combatants, manage encounters, advance turns (state in DB)
- Quest board: create/resolve quests with rune codes
- Campaign timeline: events with state machine and prerequisites
- JWT authentication shared across all features
- Medieval fantasy CSS theme (dark parchment, gold accents, rune-style fonts)
- All features loosely connected — same login, same DB, but independent functionality

### Stack & Technical Prerequisites
| Layer | Technology |
|-------|-----------|
| Runtime | PHP 8.3 with built-in server (`php -S`) |
| Type System | `declare(strict_types=1)` everywhere |
| Package Manager | Composer with PSR-4 autoloading |
| Database | SQLite via PDO (shared across all features) |
| Frontend | HTML + vanilla JS + CSS (no frameworks) |
| Auth | JWT Bearer token (shared login for all features) |
| API Format | JSON REST with response envelope `{success, data, error}` |
| Environment | `vlucas/phpdotenv` for configuration |
| No Framework | Custom Router; no Laravel/Symfony |
| Testing | No tests required (capstone is about integration) |

### File Structure
```
week-5/
├── composer.json
├── .env / .env.example
├── .gitignore
├── public/
│   ├── index.php               # API front controller
│   ├── index.html              # Single-page app with tabs
│   ├── css/
│   │   └── style.css           # Medieval fantasy theme
│   └── js/
│       ├── api.js              # Shared fetch helpers + JWT handling
│       ├── dice.js             # Wyrmroll tab logic
│       ├── battle.js           # Turnwarden tab logic
│       ├── quest.js            # Runebind tab logic
│       └── timeline.js         # Chroniclekeep tab logic
├── src/
│   ├── Auth/
│   │   └── AuthService.php     # JWT + Argon2id (reused pattern)
│   ├── Dice/
│   │   ├── DiceService.php     # Roll logic + notation parsing
│   │   └── DiceRepository.php  # Roll history persistence
│   ├── Battle/
│   │   ├── CombatantType.php   # Enum
│   │   ├── BattleService.php   # Turn control, damage, heal
│   │   └── BattleRepository.php # Combatants + battles in DB
│   ├── Quest/
│   │   ├── QuestDanger.php     # Enum
│   │   ├── QuestService.php    # Rune generation, validation
│   │   └── QuestRepository.php # Quest CRUD
│   ├── Timeline/
│   │   ├── EventType.php       # Enum
│   │   ├── EventStatus.php     # Enum + state machine
│   │   ├── EventService.php    # CRUD + status transitions
│   │   └── EventRepository.php # Event CRUD + prerequisites
│   └── Http/
│       ├── Router.php
│       └── JsonResponse.php
└── vendor/
```

### API Endpoints
```
Auth:
  POST /api/register
  POST /api/login

Dice (Wyrmroll):
  POST /api/dice/roll            # Roll dice, save to history
  GET  /api/dice/history         # Get roll history

Battle (Turnwarden):
  GET  /api/combatants           # List registered combatants
  POST /api/combatants           # Register combatant
  POST /api/battles              # Start battle
  GET  /api/battles/{id}         # Get battle state
  POST /api/battles/{id}/turn    # Advance turn
  POST /api/battles/{id}/damage  # Damage combatant
  POST /api/battles/{id}/heal    # Heal combatant
  POST /api/battles/{id}/end     # End battle

Quests (Runebind):
  POST /api/quests               # Create quest
  GET  /api/quests               # List quests
  GET  /api/quests/{rune}        # Resolve rune
  DELETE /api/quests/{rune}      # Delete quest

Timeline (Chroniclekeep):
  POST /api/events               # Create event
  GET  /api/events               # List events (paginated)
  GET  /api/events/{id}          # Get event
  PUT  /api/events/{id}          # Update event
  PATCH /api/events/{id}/status  # Change status
  DELETE /api/events/{id}        # Delete event
  GET  /api/timeline             # Timeline view
  GET  /api/timeline/critical-path
```

### Frontend Tabs
| Tab | Brand | Icon | Features |
|-----|-------|------|----------|
| Dice | Wyrmroll | 🎲 | Notation input, roll button, result display, scrollable history |
| Battle | Turnwarden | ⚔️ | Combatant registry, battle creation, turn order, HP management |
| Quests | Runebind | 📜 | Quest form, rune display, quest list, resolve by rune |
| Timeline | Chroniclekeep | 📅 | Event list, status badges, prerequisite display, state transitions |

### Scope Exclusions
- No tests (capstone focuses on integration, not coverage)
- No real-time updates (manual refresh or button to reload)
- No deep cross-feature integration (features are co-located, not interlinked)
- No mobile-first design (desktop-oriented)
- No pagination on frontend (simple lists)

### Base Accept Points
- [ ] Single `index.html` with tab navigation switching between 4 feature sections
- [ ] Medieval fantasy CSS: dark parchment background, gold/amber accents, serif/rune heading font
- [ ] `api.js`: shared `apiFetch()` with JWT header injection, login/register forms, token storage in localStorage
- [ ] `dice.js`: notation input, roll via POST, display result with emoji (🎯/💀), scrollable history from GET
- [ ] `battle.js`: register combatant form, start battle flow, turn advancement, damage/heal, battle state display
- [ ] `quest.js`: create quest form, quest list, resolve-by-rune input, delete button
- [ ] `timeline.js`: create event form (with goal/conflict/cliffhanger), event list with status badges, status change buttons, timeline and critical path views
- [ ] Unified API backend: one Composer project, PSR-4, shared SQLite database
- [ ] All 4 feature domains in separate namespace directories (`App\Dice\`, `App\Battle\`, `App\Quest\`, `App\Timeline\`)
- [ ] JWT auth shared across all protected endpoints
- [ ] Dice roll history persisted in DB (notation, results, total, rolled_at)
- [ ] Battle state persisted in DB (combatants, current turn, round, HP, started_at/ended_at)
- [ ] Run with `php -S localhost:8082 public/index.php` — serves both API and static files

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
