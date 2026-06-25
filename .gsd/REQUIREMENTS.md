# Requirements

## v1 — Week 1: Wyrmroll (Dice Roller CLI)
- [x] REQ-1: Prompt user for dice notation via readline() (interactive terminal input)
- [x] REQ-2: Parse notation `<count>d<faces>[+|-<modifier>]` — count defaults to 1 when omitted (e.g., `d20` = `1d20`)
- [x] REQ-3: Roll correct number of dice with correct faces, apply modifier, return individual results + total
- [x] REQ-4: Output format: `🎲 3d6+2 → [4, 6🎯, 1💀] + 2 = 13` (emoji on crits and fumbles)
- [x] REQ-5: Handle invalid input with clear error message and exit(1) — no exceptions, just if validation
- [x] REQ-6: All functions declare parameter types and return types; strict_types in every file
- [x] REQ-7: Procedural only — no classes, no objects, no autoloading
- [x] REQ-8: Single-shot execution — one roll per run, no session loop

## v2 — Week 2: Turnwarden (Initiative Tracker CLI)
- [x] REQ-9: Combatant class with constructor promotion, readonly props, CombatantType enum
- [x] REQ-10: Combatant methods: takeDamage, heal, isAlive, getDisplayName
- [x] REQ-11: BossCombatant subclass with #[Override] on getDisplayName() appending ★
- [x] REQ-12: Battle class with combatants, turn control, round tracking, timestamps
- [x] REQ-13: Custom exceptions: InvalidTurnException, CombatantAlreadyAddedException
- [x] REQ-14: Menu-driven CLI loop (main menu + battle sub-menu)
- [x] REQ-15: Combatants persist in memory across battles; initiative assigned manually per battle
- [x] REQ-16: Turn control: advance turns, skip dead, track rounds
- [x] REQ-17: Add combatants mid-battle (reinforcements)
- [x] REQ-18: Plain text output with emoji for battle state (no Heredoc, no StatusEffects)

## v3 — Week 3: Runebind (Quest Codex Shortener API)
- [x] REQ-19: SQLite schema auto-created (quests + gm_users tables)
- [x] REQ-20: Database singleton, QuestRepository, QuestService, AuthService classes
- [x] REQ-21: GM registration/login with Argon2id + JWT Bearer token auth
- [x] REQ-22: REST endpoints: POST /register, POST /login, POST /quests, GET /quests, GET /quests/{rune}, DELETE /quests/{rune}
- [x] REQ-23: json_validate() on API input, response envelope {success, data, error}
- [x] REQ-24: QuestDanger enum, form validation, proper HTTP status codes
- [x] REQ-25: All queries via prepared statements; accept_count incremented on resolve

## v4 — Week 4: Chroniclekeep (Campaign Timeline API)
- [x] REQ-26: Composer PSR-4 project structure with proper separation of concerns
- [x] REQ-27: EventType and EventStatus enums with state machine transitions
- [x] REQ-28: CampaignEvent model with typed class constants and validation
- [x] REQ-29: EventService and TimelineService with prerequisite logic
- [x] REQ-30: EventRepository with PDO CRUD and pagination
- [x] REQ-31: Custom exceptions (StateTransitionException, ValidationException, NotFoundException)
- [x] REQ-32: Router with full REST endpoints + JsonResponse envelope
- [x] REQ-33: PHPUnit tests with data providers for all business logic
- [x] REQ-34: .env configuration, dependency injection, no global state

## v5 — Week 5: Guildmaster (Unified Session Toolkit)
- [ ] REQ-35: Single-page HTML with tab navigation (Wyrmroll, Turnwarden, Runebind, Chroniclekeep)
- [ ] REQ-36: Medieval fantasy CSS theme (dark parchment, gold accents, rune fonts)
- [ ] REQ-37: api.js with shared apiFetch(), JWT handling, login/register UI
- [ ] REQ-38: dice.js — roll via API, display with emoji, persistent history from DB
- [ ] REQ-39: battle.js — register combatants, start/manage battles, turn advancement, damage/heal
- [ ] REQ-40: quest.js — create quest, list, resolve by rune, delete
- [ ] REQ-41: timeline.js — CRUD events with narrative fields, status transitions, timeline/critical-path
- [ ] REQ-42: Unified Composer PSR-4 backend with 4 feature namespaces (Dice, Battle, Quest, Timeline)
- [ ] REQ-43: Shared SQLite DB — dice history + battle state persisted
- [ ] REQ-44: JWT auth shared across all protected endpoints

## Phase traceability
| Req     | Phase | Status    |
|---------|-------|-----------|
| REQ-1   | v1    | done      |
| REQ-2   | v1    | done      |
| REQ-3   | v1    | done      |
| REQ-4   | v1    | done      |
| REQ-5   | v1    | done      |
| REQ-6   | v1    | done      |
| REQ-7   | v1    | done      |
| REQ-8   | v1    | done      |
| REQ-9   | v2    | done      |
| REQ-10  | v2    | done      |
| REQ-11  | v2    | done      |
| REQ-12  | v2    | done      |
| REQ-13  | v2    | done      |
| REQ-14  | v2    | done      |
| REQ-15  | v2    | done      |
| REQ-16  | v2    | done      |
| REQ-17  | v2    | done      |
| REQ-18  | v2    | done      |
| REQ-19  | v3    | done      |
| REQ-20  | v3    | done      |
| REQ-21  | v3    | done      |
| REQ-22  | v3    | done      |
| REQ-23  | v3    | done      |
| REQ-24  | v3    | done      |
| REQ-25  | v3    | done      |
| REQ-26  | v4    | done      |
| REQ-27  | v4    | done      |
| REQ-28  | v4    | done      |
| REQ-29  | v4    | done      |
| REQ-30  | v4    | done      |
| REQ-31  | v4    | done      |
| REQ-32  | v4    | done      |
| REQ-33  | v4    | done      |
| REQ-34  | v4    | done      |
| REQ-35  | v5    | pending   |
| REQ-36  | v5    | pending   |
| REQ-37  | v5    | pending   |
| REQ-38  | v5    | pending   |
| REQ-39  | v5    | pending   |
| REQ-40  | v5    | pending   |
| REQ-41  | v5    | pending   |
| REQ-42  | v5    | pending   |
| REQ-43  | v5    | pending   |
| REQ-44  | v5    | pending   |
