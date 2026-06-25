# Guildmaster — The Complete Session Toolkit

## The Problem

By the end of a campaign a Game Master is juggling four separate tools: one to roll dice, one to track combat, one to manage quests, and one to plan the timeline. Four logins, four databases, four browser tabs. The capstone challenge is to bring them all under one roof.

## The Solution

Guildmaster unifies all four previous weeks into a single application — one Composer PSR-4 backend, one shared SQLite database, one JWT login, and one single-page frontend with four branded tabs:

| Tab | Brand | Icon | What it does |
|-----|-------|------|--------------|
| Dice | Wyrmroll | 🎲 | Roll dice notation, view persistent roll history |
| Battle | Turnwarden | ⚔️ | Register combatants, run encounters, advance turns, damage/heal |
| Quests | Runebind | 📜 | Create quests, resolve by rune code, delete |
| Timeline | Chroniclekeep | 📅 | Events with goal/conflict/cliffhanger, state machine, critical path |

The features are co-located, not interlinked — same login and DB, but each tab works independently. The frontend is vanilla HTML + CSS + JavaScript (no frameworks) with a medieval fantasy theme (dark parchment, gold accents).

## Getting Started

**Requirements:** PHP 8.3+ with the `pdo_sqlite` extension, Composer

```bash
cd week-5
cp .env.example .env          # then set a real JWT_SECRET
composer install              # installs vlucas/phpdotenv
php -S localhost:8082 public/index.php
```

Open <http://localhost:8082> in a browser. Register a Guild Master account from the login overlay, then use the tabs. The SQLite database auto-creates at `data/guildmaster.db` on first run.

## API Endpoints

All endpoints return the envelope `{"success": bool, "data": mixed, "error": ?string, "meta": ?object}`. Every endpoint except register/login requires an `Authorization: Bearer <token>` header.

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/register` | Create a Guild Master account |
| POST | `/api/login` | Get a JWT token |
| POST | `/api/dice/roll` | Roll dice, save to history |
| GET | `/api/dice/history` | Get this user's roll history |
| POST | `/api/combatants` | Register a combatant |
| GET | `/api/combatants` | List registered combatants |
| POST | `/api/battles` | Start a battle |
| GET | `/api/battles/{id}` | Get battle state |
| POST | `/api/battles/{id}/turn` | Advance turn (skips dead, increments round) |
| POST | `/api/battles/{id}/damage` | Damage a combatant |
| POST | `/api/battles/{id}/heal` | Heal a combatant |
| POST | `/api/battles/{id}/end` | End the battle |
| POST | `/api/quests` | Create a quest (auto-generated rune code) |
| GET | `/api/quests` | List quests |
| GET | `/api/quests/{rune}` | Resolve quest by rune (increments accept count) |
| DELETE | `/api/quests/{rune}` | Delete a quest |
| POST | `/api/events` | Create a campaign event |
| GET | `/api/events` | List events (paginated) |
| PATCH | `/api/events/{id}/status` | Change event status |
| DELETE | `/api/events/{id}` | Delete an event |
| GET | `/api/timeline` | Chronological timeline (paginated) |
| GET | `/api/timeline/critical-path` | Events blocking others |

## Project Structure

```
week-5/
├── composer.json            # PSR-4 App\ → src/, vlucas/phpdotenv
├── .env / .env.example      # DB_PATH, JWT_SECRET, JWT_EXPIRY, APP_DEBUG
├── public/
│   ├── index.php            # Front controller: static files + API routing
│   ├── index.html           # Single-page app with 4 tabs
│   ├── css/style.css        # Medieval fantasy theme
│   └── js/
│       ├── api.js           # Shared apiFetch() + JWT + login/register UI
│       ├── dice.js          # Wyrmroll tab
│       ├── battle.js        # Turnwarden tab
│       ├── quest.js         # Runebind tab
│       └── timeline.js      # Chroniclekeep tab
└── src/
    ├── Auth/AuthService.php          # JWT (HMAC-SHA256) + Argon2id
    ├── Dice/
    │   ├── DiceService.php           # Notation parse + roll
    │   └── DiceRepository.php        # Roll history persistence
    ├── Battle/
    │   ├── CombatantType.php         # Enum (Player|Monster|NPC|Boss)
    │   ├── BattleService.php         # Turn control, damage, heal
    │   └── BattleRepository.php      # Combatants + battles in DB
    ├── Quest/
    │   ├── QuestDanger.php           # Enum (Trivial|Dangerous|Lethal|Mythic)
    │   ├── QuestService.php          # Rune generation, validation
    │   └── QuestRepository.php       # Quest CRUD
    ├── Timeline/
    │   ├── EventType.php             # Enum
    │   ├── EventStatus.php           # Enum + state machine
    │   ├── EventService.php          # CRUD + status transitions
    │   └── EventRepository.php       # Event CRUD + prerequisites
    └── Http/
        ├── Router.php                # Regex router with {param} capture
        └── JsonResponse.php          # Standardized envelope
```

## Code Explanation

### Front Controller serves both API and static files

`public/index.php` first checks whether the request maps to an existing non-PHP file (HTML, CSS, JS) and streams it with the right MIME type. Anything else falls through to the autoloader, dependency injection, and the router:

```php
$filePath = __DIR__ . $requestUri;
if (is_file($filePath) && !str_ends_with($filePath, '.php')) {
    header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
    readfile($filePath);
    exit;
}
```

This is why `php -S localhost:8082 public/index.php` serves the whole app — API and frontend — from one command.

### Shared JWT auth across all features

`AuthService` issues a stateless HS256 token; every protected route runs through one `requireAuth()` helper that validates the Bearer token and returns the payload. The user id (`sub`) scopes per-user data like dice history and combatants.

```php
function requireAuth(AuthService $auth): array {
    $token = str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;
    $payload = $auth->validateToken($token);
    if ($payload === null) JsonResponse::send(error: 'Unauthorized', status: 401);
    return $payload;
}
```

Passwords use Argon2id; tokens are signed with `hash_hmac` and verified with `hash_equals` to avoid timing attacks.

### Dice rolling with persistence (Wyrmroll)

`DiceService::roll()` parses `<count>d<sides>[±mod]`, rolls with `random_int`, builds a formatted string, and persists the result via `DiceRepository` so the history survives page reloads:

```php
$total = array_sum($results) + $parsed['modifier'];
$formatted = $notation . ' → [' . implode(', ', $results) . ']' /* +mod */ . ' = ' . $total;
$saved = $this->repo->save($userId, $notation, $results, $parsed['modifier'], $total);
```

### State machine (Chroniclekeep)

`EventStatus::canTransitionTo()` enforces valid lifecycle moves; terminal states reject all transitions, and invalid attempts return 422:

```php
return match ($this) {
    self::Planned => in_array($new, [self::Active, self::Cancelled], true),
    self::Active  => in_array($new, [self::Resolved, self::Retconned, self::Cancelled], true),
    self::Resolved, self::Retconned, self::Cancelled => false,
};
```

## Architecture Concepts

| Concept | Where |
|---------|-------|
| PSR-4 Autoloading | composer.json → `App\` namespace, one folder per feature |
| Feature Namespaces | `App\Dice`, `App\Battle`, `App\Quest`, `App\Timeline` |
| Dependency Injection | Services receive Repositories; routes receive services via closures |
| Shared SQLite DB | One PDO instance shared across all repositories |
| Backed Enums | CombatantType, QuestDanger, EventType, EventStatus |
| State Machine | EventStatus::canTransitionTo() |
| JWT Bearer Auth | AuthService (HMAC-SHA256) + Argon2id, shared `requireAuth()` |
| Regex Router | Http\Router with `{param}` capture |
| Response Envelope | Http\JsonResponse with `meta` support |
| Environment Config | vlucas/phpdotenv |
| Static + API server | Single `public/index.php` front controller |

## Security Notes

- All database access uses PDO prepared statements.
- Passwords are hashed with Argon2id; never stored or logged in plaintext.
- JWT signatures are verified with constant-time `hash_equals`.
- `JWT_SECRET` lives in `.env` (git-ignored) — set a strong value before deploying; the `.env.example` default `change-me` is for local dev only.
- This capstone has no rate limiting or HTTPS enforcement; it is intended for local development, not public exposure.
