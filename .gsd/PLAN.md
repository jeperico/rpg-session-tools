# Implement Week 3: Runebind — Quest Codex Shortener API

## Objective

Build a REST API in PHP 8.3 with SQLite storage, manual JWT Bearer auth, and controller-based routing where GMs register/login to create quests (assigned short rune codes) and players resolve runes publicly — 10 files, no Composer, no framework.

## Files to touch

- create: `week-3/config.php`
- create: `week-3/Database.php`
- create: `week-3/helpers.php`
- create: `week-3/AuthService.php`
- create: `week-3/QuestDanger.php`
- create: `week-3/QuestRepository.php`
- create: `week-3/QuestService.php`
- create: `week-3/controllers/AuthController.php`
- create: `week-3/controllers/QuestController.php`
- create: `week-3/index.php`

## Steps

1. **Create `week-3/config.php`** — Constants: `DB_PATH` (SQLite file path via `__DIR__`), `JWT_SECRET` (hardcoded dev key), `JWT_EXPIRY` (3600 seconds).

2. **Create `week-3/Database.php`** — Singleton class with `static getInstance(): PDO`. On first call: creates PDO with SQLite, sets `ERRMODE_EXCEPTION`, enables WAL journal mode, runs `CREATE TABLE IF NOT EXISTS` for `gm_users` and `quests` tables per schema.

3. **Create `week-3/helpers.php`** — Procedural helper functions:
   - `jsonResponse(int $status, mixed $data, ?string $error): never` — sets HTTP status, outputs `{"success","data","error"}` envelope, exits.
   - `getRequestBody(): string` — returns `file_get_contents('php://input')`.
   - `getAuthToken(): ?string` — extracts Bearer token from `Authorization` header, returns null if missing/malformed.

4. **Create `week-3/AuthService.php`** — Class with static methods:
   - `hashPassword(string $pw): string` — `password_hash()` with Argon2id.
   - `verifyPassword(string $pw, string $hash): bool` — `password_verify()`.
   - `createToken(int $userId, string $username): string` — builds JWT with base64url header+payload, HMAC-SHA256 signature.
   - `validateToken(string $token): ?array` — splits, verifies signature with `hash_equals()`, checks expiry, returns payload or null.
   - Private helper: `base64urlEncode(string $data): string`, `base64urlDecode(string $data): string`.

5. **Create `week-3/QuestDanger.php`** — Backed string enum `QuestDanger` with cases: `Trivial = 'Trivial'`, `Dangerous = 'Dangerous'`, `Lethal = 'Lethal'`, `Mythic = 'Mythic'`. Static method `tryFromName(string $value): ?self` using `tryFrom()`.

6. **Create `week-3/QuestRepository.php`** — Class with methods (all using prepared statements):
   - `createUser(string $username, string $passwordHash): int` — INSERT into gm_users, returns id.
   - `findUserByUsername(string $username): ?array` — SELECT from gm_users.
   - `createQuest(string $runeCode, string $title, string $description, int $rewardGold, string $dangerLevel, string $location, int $createdBy): array` — INSERT into quests, returns full row.
   - `findAllQuests(): array` — SELECT all quests.
   - `findQuestByRune(string $runeCode): ?array` — SELECT by rune_code.
   - `incrementAcceptCount(string $runeCode): void` — UPDATE accept_count + 1.
   - `deleteQuest(string $runeCode): void` — DELETE by rune_code.
   - `runeExists(string $runeCode): bool` — check if rune_code is taken.

7. **Create `week-3/QuestService.php`** — Class with static methods:
   - `generateRuneCode(QuestRepository $repo): string` — generates random 4-char uppercase alphanumeric, retries on collision.
   - `validateQuestData(array $data): array` — validates all 5 fields (title max 120, description max 2000, reward_gold > 0, danger_level in enum, location max 100), returns array of error strings.

8. **Create `week-3/controllers/AuthController.php`** — Class with static methods:
   - `register(): never` — validates JSON with `json_validate()`, checks username (3+ chars) and password (4+ chars), hashes password, creates user, returns 201.
   - `login(): never` — validates JSON, finds user, verifies password, returns JWT token with 200.

9. **Create `week-3/controllers/QuestController.php`** — Class with static methods:
   - `create(): never` — requires auth (validates JWT), validates JSON with `json_validate()`, validates fields via QuestService, generates rune, creates quest, returns 201.
   - `list(): never` — no auth, returns all quests with 200.
   - `resolve(string $runeCode): never` — no auth, finds quest by rune, increments accept_count, returns quest with 200. Returns 404 if not found.
   - `delete(string $runeCode): never` — requires auth, verifies JWT user owns the quest (created_by matches sub), deletes, returns 200. Returns 403 if not owner, 404 if not found.

10. **Create `week-3/index.php`** — Front controller:
    - `declare(strict_types=1)`, require_once all files.
    - Set `Content-Type: application/json` header.
    - Extract method and path from `$_SERVER`.
    - Route using if/elseif with `preg_match` for rune segments:
      - `POST /register` → `AuthController::register()`
      - `POST /login` → `AuthController::login()`
      - `POST /quests` → `QuestController::create()`
      - `GET /quests` (exact) → `QuestController::list()`
      - `GET /quests/{rune}` → `QuestController::resolve($rune)`
      - `DELETE /quests/{rune}` → `QuestController::delete($rune)`
      - Default → 404 jsonResponse
    - Pattern: `#^/quests/([A-Z0-9]+)$#i`

## Verification

```bash
# 1. Syntax check all files
php -l week-3/config.php week-3/Database.php week-3/helpers.php week-3/AuthService.php week-3/QuestDanger.php week-3/QuestRepository.php week-3/QuestService.php week-3/controllers/AuthController.php week-3/controllers/QuestController.php week-3/index.php

# 2. Verify DB auto-creates
php -r "require 'week-3/config.php'; require 'week-3/Database.php'; Database::getInstance(); echo 'DB OK';"

# 3. Start server and run endpoint tests
php -S localhost:8000 week-3/index.php &
SERVER_PID=$!
sleep 1

# Register
curl -s -o /tmp/reg.json -w '%{http_code}' -X POST http://localhost:8000/register \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"sword123"}'
# Expect: 201, {"success":true,"data":{"id":1,"username":"gm1"},"error":null}

# Login
curl -s -o /tmp/login.json -w '%{http_code}' -X POST http://localhost:8000/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"sword123"}'
# Expect: 200, response contains token
TOKEN=$(php -r "echo json_decode(file_get_contents('/tmp/login.json'))->data->token;")

# Create quest (authenticated)
curl -s -o /tmp/quest.json -w '%{http_code}' -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"title":"Slay the Dragon","description":"A fearsome beast awaits","reward_gold":500,"danger_level":"Lethal","location":"Shadow Cave"}'
# Expect: 201, response contains rune_code
RUNE=$(php -r "echo json_decode(file_get_contents('/tmp/quest.json'))->data->rune_code;")

# List quests (public)
curl -s -w '%{http_code}' http://localhost:8000/quests
# Expect: 200, array with 1 quest

# Resolve rune (public, increments accept_count)
curl -s -w '%{http_code}' http://localhost:8000/quests/$RUNE
# Expect: 200, accept_count = 1

# Resolve again
curl -s -w '%{http_code}' http://localhost:8000/quests/$RUNE
# Expect: 200, accept_count = 2

# Delete quest (authenticated, owner)
curl -s -w '%{http_code}' -X DELETE http://localhost:8000/quests/$RUNE \
  -H "Authorization: Bearer $TOKEN"
# Expect: 200

# Resolve deleted rune
curl -s -w '%{http_code}' http://localhost:8000/quests/$RUNE
# Expect: 404

# Invalid JSON
curl -s -w '%{http_code}' -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d 'not json'
# Expect: 400

# Invalid token
curl -s -w '%{http_code}' -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer invalidtoken' \
  -d '{"title":"x","description":"x","reward_gold":1,"danger_level":"Trivial","location":"x"}'
# Expect: 401

# Missing auth on protected route
curl -s -w '%{http_code}' -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -d '{"title":"x","description":"x","reward_gold":1,"danger_level":"Trivial","location":"x"}'
# Expect: 401

# Cleanup
kill $SERVER_PID
rm -f week-3/runebind.db /tmp/reg.json /tmp/login.json /tmp/quest.json

# 4. Verify json_validate() usage
grep -l 'json_validate' week-3/controllers/*.php
# Expect: both controller files listed

# 5. Verify prepared statements (no string interpolation in SQL)
grep -n '->prepare(' week-3/QuestRepository.php | wc -l
# Expect: 7+ (one per query method)
```

## Rollback

```bash
rm -rf week-3/
git checkout -- week-3/ 2>/dev/null || true
```
