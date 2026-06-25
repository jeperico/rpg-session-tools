# Runebind — The Quest Codex Shortener

## The Problem

In online RPG sessions, GMs need a quick way to share quest details with players without spoiling everything upfront. You want to hand out a short code — a "rune" — and let players reveal the quest when they're ready. No signup required for players, just enter the rune and get the details.

## The Solution

Runebind is a REST API where Game Masters register, authenticate via JWT, and create quests that receive a short rune code (e.g., `A7X9`). Players enter the rune publicly to reveal quest details. Each resolution increments an accept counter so the GM knows how many adventurers have seen the quest.

```
POST /quests → 201 {"rune_code": "A7X9", "title": "Slay the Dragon", ...}
GET  /quests/A7X9 → 200 {"title": "Slay the Dragon", "accept_count": 3, ...}
```

## Getting Started

**Requirements:** PHP 8.3+

### Start the server

```bash
php -S localhost:8000 week-3/index.php
```

Or with Make:

```bash
make serve
```

### Quick test

```bash
make test
```

This runs the full flow: register → login → create quest → list quests → cleanup.

## API Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/register` | No | Create a GM account |
| POST | `/login` | No | Get a JWT token |
| POST | `/quests` | Bearer | Create a quest (returns rune code) |
| GET | `/quests` | No | List all quests |
| GET | `/quests/{rune}` | No | Resolve a rune (increments accept_count) |
| DELETE | `/quests/{rune}` | Bearer | Delete own quest |

All responses use the envelope: `{"success": bool, "data": mixed, "error": ?string}`

See [API_TESTING.md](API_TESTING.md) for full curl examples.

## Code Explanation

10 files, ~400 lines, no framework, no Composer.

### `config.php`

Constants: SQLite database path, JWT secret key, token expiry (3600s).

### `Database.php` — Singleton PDO

Creates the SQLite database and tables on first call:

- `gm_users` — id, username, password_hash, created_at
- `quests` — id, rune_code (UNIQUE), title, description, reward_gold, danger_level, location, created_by, accept_count, created_at

### `AuthService.php` — JWT Implementation

Manual JWT with HMAC-SHA256:
- `hashPassword()` / `verifyPassword()` — Argon2id
- `createToken(int $userId, string $username)` — builds `header.payload.signature`
- `validateToken(string $token)` — verifies signature, checks expiry

No external library — base64url encode/decode, `hash_hmac()`, and `hash_equals()`.

### `QuestDanger.php` — Backed Enum

```php
enum QuestDanger: string
{
    case Trivial = 'Trivial';
    case Dangerous = 'Dangerous';
    case Lethal = 'Lethal';
    case Mythic = 'Mythic';
}
```

### `QuestRepository.php`

All database queries via prepared statements:
- `createUser()` / `findUserByUsername()`
- `createQuest()` / `findAllQuests()` / `findQuestByRune()`
- `incrementAcceptCount()` / `deleteQuest()` / `runeExists()`

### `QuestService.php`

- `generateRuneCode()` — random 4-char alphanumeric, retries on collision
- `validateQuestData()` — validates title (max 120), description (max 2000), reward_gold (> 0), danger_level (valid enum), location (max 100)

### `controllers/AuthController.php`

- `register()` — validates JSON with `json_validate()`, hashes password, creates user, returns 201
- `login()` — verifies credentials, returns JWT token

### `controllers/QuestController.php`

- `create()` — requires Bearer token, validates fields, generates rune, returns 201
- `list()` — public, returns all quests
- `resolve()` — public, increments accept_count, returns quest
- `delete()` — requires Bearer token, verifies ownership, deletes quest

### `index.php` — Front Controller

Routes requests to controllers using method + path matching with `preg_match` for rune segments.

### `helpers.php`

- `jsonResponse(int $status, mixed $data, ?string $error): never` — sends envelope and exits
- `getRequestBody(): string` — reads `php://input`
- `getAuthToken(): ?string` — extracts Bearer token from Authorization header

## Key Concepts

| Concept | Where |
|---------|-------|
| PDO + SQLite | Database.php |
| Prepared statements | QuestRepository.php (all queries) |
| JWT (manual) | AuthService.php |
| Argon2id hashing | AuthService.php |
| `json_validate()` (PHP 8.3) | Both controllers |
| Backed Enum | QuestDanger.php |
| REST + HTTP status codes | controllers/, index.php |
| Response envelope | helpers.php |
| Front controller pattern | index.php |
