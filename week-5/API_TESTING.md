# Guildmaster — Testing Guide

This guide walks through testing every feature of the unified toolkit: the web UI, the shared auth, and all four API domains (Dice, Battle, Quest, Timeline).

## Setup

```bash
cd week-5
cp .env.example .env          # set a real JWT_SECRET
composer install
php -S localhost:8082 public/index.php
```

The SQLite database auto-creates at `data/guildmaster.db` on first request.

## Testing the Web UI

1. Open <http://localhost:8082> — you should see the "Enter the Guild Hall" overlay.
2. Type a username + password (min 6 chars) and click **Register**, then **Login**.
3. The four tabs appear: 🎲 Wyrmroll, ⚔️ Turnwarden, 📜 Runebind, 📅 Chroniclekeep.
4. **Wyrmroll:** enter `3d6+2`, click Roll, confirm the result and that it appears in History (reload the page — history persists).
5. **Turnwarden:** register a combatant, start a battle selecting it, advance turns, apply damage/heal.
6. **Runebind:** create a quest, copy its rune code, resolve it via the rune input, delete it.
7. **Chroniclekeep:** create an event with goal/conflict/cliffhanger, change its status, view the critical path.
8. Click **Logout** — the overlay should return and the JWT is cleared from localStorage.

## Smoke Test the Whole API (copy-paste)

```bash
BASE=http://localhost:8082

# Register + login, capture token
curl -s -X POST $BASE/api/register -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}'
TOKEN=$(curl -s -X POST $BASE/api/login -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}' \
  | php -r "echo json_decode(file_get_contents('php://stdin'))->data->token;")
echo "TOKEN=$TOKEN"
```

All endpoints except register/login require `-H "Authorization: Bearer $TOKEN"`.
Response envelope: `{"success": bool, "data": mixed, "error": ?string, "meta": ?object}`.

## Auth

```bash
# Register
curl -s -X POST $BASE/api/register -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}'

# Login (returns {"data":{"token":"..."}})
curl -s -X POST $BASE/api/login -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}'
```

## 🎲 Wyrmroll (Dice)

```bash
# Roll dice (notation: <count>d<sides>[±mod])
curl -s -X POST $BASE/api/dice/roll \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"notation":"3d6+2"}'

# Roll history (this user only)
curl -s $BASE/api/dice/history -H "Authorization: Bearer $TOKEN"
```

## ⚔️ Turnwarden (Battle)

```bash
# Register a combatant (type: Player|Monster|NPC|Boss)
curl -s -X POST $BASE/api/combatants \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"name":"Gornak","max_hp":45,"type":"Monster","speed":30}'

# List combatants
curl -s $BASE/api/combatants -H "Authorization: Bearer $TOKEN"

# Start a battle with initiative order
curl -s -X POST $BASE/api/battles \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"name":"Ambush","combatants":[{"combatant_id":1,"initiative":15}]}'

# Get battle state (round, turn order, HP)
curl -s $BASE/api/battles/1 -H "Authorization: Bearer $TOKEN"

# Advance turn (skips dead, increments round on wrap)
curl -s -X POST $BASE/api/battles/1/turn -H "Authorization: Bearer $TOKEN"

# Damage / heal a combatant
curl -s -X POST $BASE/api/battles/1/damage \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"combatant_id":1,"amount":10}'
curl -s -X POST $BASE/api/battles/1/heal \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"combatant_id":1,"amount":5}'

# End the battle (records ended_at)
curl -s -X POST $BASE/api/battles/1/end -H "Authorization: Bearer $TOKEN"
```

## 📜 Runebind (Quests)

```bash
# Create a quest (danger_level: Trivial|Dangerous|Lethal|Mythic)
curl -s -X POST $BASE/api/quests \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"title":"Slay Dragon","description":"Kill the red dragon","reward_gold":500,"danger_level":"Lethal","location":"Mt. Doom"}'

# List quests
curl -s $BASE/api/quests -H "Authorization: Bearer $TOKEN"

# Resolve by rune code (increments accept count) — replace A7X9
curl -s $BASE/api/quests/A7X9 -H "Authorization: Bearer $TOKEN"

# Delete by rune code
curl -s -X DELETE $BASE/api/quests/A7X9 -H "Authorization: Bearer $TOKEN"
```

## 📅 Chroniclekeep (Timeline)

```bash
# Create an event with the three narrative fields
curl -s -X POST $BASE/api/events \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"title":"Dragon Attack","description":"A dragon attacks","goal":"Survive","conflict":"Dragon is strong","cliffhanger":"Allies arrive","type":"Combat","scheduled_at":"2026-07-01"}'

# List events (paginated)
curl -s "$BASE/api/events?page=1&per_page=20" -H "Authorization: Bearer $TOKEN"

# Change status (Planned→Active→Resolved; terminal states reject)
curl -s -X PATCH $BASE/api/events/1/status \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"status":"Active"}'

# Delete event
curl -s -X DELETE $BASE/api/events/1 -H "Authorization: Bearer $TOKEN"

# Timeline + critical path
curl -s $BASE/api/timeline -H "Authorization: Bearer $TOKEN"
curl -s $BASE/api/timeline/critical-path -H "Authorization: Bearer $TOKEN"
```

## Error Cases

```bash
# 401 — missing/invalid Bearer token
curl -s $BASE/api/dice/history

# 400 — invalid JSON body
curl -s -X POST $BASE/api/dice/roll \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d 'not json'

# 400 — invalid dice notation
curl -s -X POST $BASE/api/dice/roll \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"notation":"banana"}'

# 422 — invalid state transition (Planned → Resolved skips Active)
curl -s -X PATCH $BASE/api/events/1/status \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"status":"Resolved"}'

# 404 — unknown rune code
curl -s $BASE/api/quests/ZZZZ -H "Authorization: Bearer $TOKEN"
```

| Status | Meaning |
|--------|---------|
| 200 | OK |
| 201 | Created (register, roll, combatant, battle, quest, event) |
| 400 | Bad request (invalid JSON, bad input) |
| 401 | Unauthorized (missing/invalid token) |
| 404 | Not found (unknown rune) |
| 422 | Unprocessable (invalid state transition) |

## Syntax Check (no server needed)

```bash
cd week-5
find src public/index.php -name '*.php' -exec php -l {} \;
php -r "require 'vendor/autoload.php'; new App\Http\Router();"   # autoload sanity
```

## Cleanup

```bash
rm -f week-5/data/guildmaster.db   # wipes all users, rolls, battles, quests, events
```
