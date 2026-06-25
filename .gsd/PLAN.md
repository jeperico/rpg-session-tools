# Week 5 — Guildmaster: Full Backend + Frontend (All-in-One)

## Objective

Create the complete Week 5 capstone project: unified Composer PSR-4 backend with all 4 feature namespaces (Dice, Battle, Quest, Timeline) + shared Auth + Http, a single-page HTML frontend with tab navigation, medieval fantasy CSS, and 5 JS modules (api.js, dice.js, battle.js, quest.js, timeline.js) — all served from `php -S localhost:8082 public/index.php`.

## Files to touch

- create `week-5/composer.json`
- create `week-5/.env`
- create `week-5/.env.example`
- create `week-5/.gitignore`
- create `week-5/public/index.php` (front controller: static files + API routing)
- create `week-5/public/index.html` (single-page app with 4 tabs)
- create `week-5/public/css/style.css` (medieval fantasy theme)
- create `week-5/public/js/api.js` (shared apiFetch + JWT + login/register UI)
- create `week-5/public/js/dice.js` (Wyrmroll tab)
- create `week-5/public/js/battle.js` (Turnwarden tab)
- create `week-5/public/js/quest.js` (Runebind tab)
- create `week-5/public/js/timeline.js` (Chroniclekeep tab)
- create `week-5/src/Http/Router.php` (regex router with `([^/]+)` for params)
- create `week-5/src/Http/JsonResponse.php` (envelope: success/data/error/meta)
- create `week-5/src/Auth/AuthService.php` (register/login/validateToken, Argon2id+JWT)
- create `week-5/src/Dice/DiceService.php` (parseNotation, roll, format)
- create `week-5/src/Dice/DiceRepository.php` (save roll, get history)
- create `week-5/src/Battle/CombatantType.php` (enum)
- create `week-5/src/Battle/BattleService.php` (turn control, damage, heal)
- create `week-5/src/Battle/BattleRepository.php` (combatants + battles CRUD)
- create `week-5/src/Quest/QuestDanger.php` (enum)
- create `week-5/src/Quest/QuestService.php` (rune generation, validation)
- create `week-5/src/Quest/QuestRepository.php` (quest CRUD)
- create `week-5/src/Timeline/EventType.php` (enum)
- create `week-5/src/Timeline/EventStatus.php` (enum + state machine)
- create `week-5/src/Timeline/EventService.php` (CRUD + status transitions)
- create `week-5/src/Timeline/EventRepository.php` (event CRUD + prerequisites)

## Steps

1. Create `week-5/composer.json` with PSR-4 `App\\` → `src/`, require `vlucas/phpdotenv ^5.6`.
2. Create `week-5/.env` and `.env.example` with `DB_PATH=data/guildmaster.db`, `JWT_SECRET`, `JWT_EXPIRY=3600`, `APP_DEBUG=false`.
3. Create `week-5/.gitignore` (vendor/, data/, .env).
4. Create `week-5/src/Http/Router.php` — regex-based, use `([^/]+)` for all `{param}` placeholders so rune codes (alphanumeric) work.
5. Create `week-5/src/Http/JsonResponse.php` — `send(?array $data, ?string $error, int $status, ?array $meta): never`.
6. Create `week-5/src/Auth/AuthService.php` — constructor(PDO, jwtSecret, jwtExpiry), `register()`, `login()`, `validateToken()`. Argon2id hashing, HMAC-SHA256 JWT. Creates `gm_users` table in constructor.
7. Create `week-5/src/Dice/DiceRepository.php` — constructor creates `dice_rolls` table. Methods: `save(int $userId, string $notation, array $results, int $modifier, int $total): array`, `getHistory(int $userId): array`.
8. Create `week-5/src/Dice/DiceService.php` — `parseNotation(string): array|null`, `roll(string $notation): array` (returns results+modifier+total+formatted), uses DiceRepository to persist.
9. Create `week-5/src/Battle/CombatantType.php` — backed string enum (Player, Monster, NPC, Boss) with `getIcon()`.
10. Create `week-5/src/Battle/BattleRepository.php` — constructor creates `combatants`, `battles`, `battle_combatants` tables. CRUD for combatants and battles.
11. Create `week-5/src/Battle/BattleService.php` — registerCombatant, startBattle, getBattle, advanceTurn (skip dead, increment round), damage, heal, endBattle.
12. Create `week-5/src/Quest/QuestDanger.php` — backed string enum with `tryFromName()`.
13. Create `week-5/src/Quest/QuestRepository.php` — constructor creates `quests` table. CRUD methods.
14. Create `week-5/src/Quest/QuestService.php` — `generateRuneCode()`, `validateQuestData()`, `createQuest()`, `resolveQuest()`.
15. Create `week-5/src/Timeline/EventType.php` — backed string enum.
16. Create `week-5/src/Timeline/EventStatus.php` — backed string enum with `canTransitionTo()`.
17. Create `week-5/src/Timeline/EventRepository.php` — constructor creates `events` + `event_prerequisites` tables. CRUD + prerequisites + pagination.
18. Create `week-5/src/Timeline/EventService.php` — create, update, changeStatus, delete, getTimeline, getCriticalPath.
19. Create `week-5/public/index.php` — front controller:
    - Top: detect static file requests (`return false` for existing files in public/)
    - Load autoloader, dotenv, create PDO (auto-create `data/` dir)
    - Instantiate all services with DI
    - Define `requireAuth()` helper
    - Register all API routes (auth, dice, battle, quest, timeline)
    - Dispatch
20. Create `week-5/public/index.html` — single-page HTML with login/register overlay, 4 tabs (Wyrmroll 🎲, Turnwarden ⚔️, Runebind 📜, Chroniclekeep 📅), tab content sections.
21. Create `week-5/public/css/style.css` — medieval fantasy theme: dark parchment `#2c1810`, gold accents `#d4a574`, serif heading font (Google Fonts MedievalSharp or system serif fallbacks), tab styling, form styling, scrollable result areas.
22. Create `week-5/public/js/api.js` — `apiFetch(url, options)` auto-injects Bearer token from localStorage, login/register form handlers, logout, show/hide auth UI vs main content.
23. Create `week-5/public/js/dice.js` — notation input + roll button, POST `/api/dice/roll`, display with emoji (🎯/💀), load history from GET `/api/dice/history`.
24. Create `week-5/public/js/battle.js` — combatant registration form, start battle, display turn order + HP, advance turn, damage/heal buttons.
25. Create `week-5/public/js/quest.js` — create quest form, list quests, resolve-by-rune input, delete.
26. Create `week-5/public/js/timeline.js` — create event form (title, description, goal, conflict, cliffhanger, type, scheduled_at), event list with status badges, status change buttons, timeline + critical-path views.
27. Run `cd week-5 && composer install` to generate vendor/autoload.
28. Run `php -l` on all PHP files to confirm syntax.
29. Start server and verify all endpoints and static serving.

## Verification

```bash
# 1. Composer install
cd week-5 && composer install

# 2. Syntax check all PHP
find src public/index.php -name "*.php" -exec php -l {} \;

# 3. Autoload sanity
php -r "require 'vendor/autoload.php'; new App\Http\Router();"

# 4. Start server
php -S localhost:8082 public/index.php &
SERVER_PID=$!
sleep 1

# 5. Static file serving
curl -sf http://localhost:8082/index.html | head -3

# 6. Auth: register + login
curl -sf -X POST http://localhost:8082/api/register \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}' | jq .success
TOKEN=$(curl -sf -X POST http://localhost:8082/api/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}' | jq -r .data.token)
echo "TOKEN=$TOKEN"

# 7. 401 without token
curl -sf http://localhost:8082/api/dice/history | jq .error

# 8. Dice roll
curl -sf -X POST http://localhost:8082/api/dice/roll \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"notation":"3d6+2"}' | jq .data

# 9. Dice history
curl -sf http://localhost:8082/api/dice/history \
  -H "Authorization: Bearer $TOKEN" | jq '.data | length'

# 10. Register combatant
curl -sf -X POST http://localhost:8082/api/combatants \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"name":"Gornak","max_hp":45,"type":"Monster","speed":30}' | jq .data

# 11. List combatants
curl -sf http://localhost:8082/api/combatants \
  -H "Authorization: Bearer $TOKEN" | jq '.data | length'

# 12. Start battle
BATTLE_ID=$(curl -sf -X POST http://localhost:8082/api/battles \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"name":"Ambush","combatants":[{"combatant_id":1,"initiative":15}]}' | jq -r .data.id)

# 13. Get battle state
curl -sf http://localhost:8082/api/battles/$BATTLE_ID \
  -H "Authorization: Bearer $TOKEN" | jq .data.round_number

# 14. Advance turn
curl -sf -X POST http://localhost:8082/api/battles/$BATTLE_ID/turn \
  -H "Authorization: Bearer $TOKEN" | jq .data

# 15. Damage
curl -sf -X POST http://localhost:8082/api/battles/$BATTLE_ID/damage \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"combatant_id":1,"amount":10}' | jq .data

# 16. Heal
curl -sf -X POST http://localhost:8082/api/battles/$BATTLE_ID/heal \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"combatant_id":1,"amount":5}' | jq .data

# 17. End battle
curl -sf -X POST http://localhost:8082/api/battles/$BATTLE_ID/end \
  -H "Authorization: Bearer $TOKEN" | jq .data.ended_at

# 18. Create quest
curl -sf -X POST http://localhost:8082/api/quests \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"title":"Slay Dragon","description":"Kill the red dragon","reward_gold":500,"danger_level":"Lethal","location":"Mt. Doom"}' | jq .data.rune_code
RUNE=$(curl -sf http://localhost:8082/api/quests \
  -H "Authorization: Bearer $TOKEN" | jq -r '.data[0].rune_code')

# 19. Resolve quest by rune
curl -sf http://localhost:8082/api/quests/$RUNE \
  -H "Authorization: Bearer $TOKEN" | jq .data.title

# 20. Delete quest
curl -sf -X DELETE http://localhost:8082/api/quests/$RUNE \
  -H "Authorization: Bearer $TOKEN" | jq .success

# 21. Create event
EVENT_ID=$(curl -sf -X POST http://localhost:8082/api/events \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"title":"Dragon Attack","description":"A dragon attacks","goal":"Survive","conflict":"Dragon is strong","cliffhanger":"Allies arrive","type":"Combat","scheduled_at":"2026-07-01"}' | jq -r .data.id)

# 22. List events
curl -sf http://localhost:8082/api/events \
  -H "Authorization: Bearer $TOKEN" | jq '.data | length'

# 23. Change event status
curl -sf -X PATCH http://localhost:8082/api/events/$EVENT_ID/status \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"status":"Active"}' | jq .data.status

# 24. Timeline + critical path
curl -sf http://localhost:8082/api/timeline \
  -H "Authorization: Bearer $TOKEN" | jq .success
curl -sf http://localhost:8082/api/timeline/critical-path \
  -H "Authorization: Bearer $TOKEN" | jq .success

# 25. Cleanup
kill $SERVER_PID 2>/dev/null
rm -f week-5/data/guildmaster.db
```

## Rollback

```bash
rm -rf week-5/
```
