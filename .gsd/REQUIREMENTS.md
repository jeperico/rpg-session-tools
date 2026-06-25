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

## v3 — Week 3: Runebind (Quest Codex Shortener Web App)
- [ ] REQ-16: MySQL schema for quests and gm_users tables
- [ ] REQ-17: Database singleton, QuestRepository, QuestService classes
- [ ] REQ-18: GM registration/login with Argon2id, secure sessions, CSRF
- [ ] REQ-19: Web routes for quest creation, resolution, GM dashboard with pagination
- [ ] REQ-20: REST API routes with proper HTTP status codes and json_validate()
- [ ] REQ-21: QuestDanger enum, form validation, medieval fantasy CSS
- [ ] REQ-22: All queries via prepared statements; transactions where needed

## v4 — Week 4: Chroniclekeep (Campaign Timeline API)
- [ ] REQ-23: Composer PSR-4 project structure with proper separation of concerns
- [ ] REQ-24: EventType and EventStatus enums with state machine transitions
- [ ] REQ-25: CampaignEvent model with typed class constants and validation
- [ ] REQ-26: EventService and TimelineService with prerequisite logic
- [ ] REQ-27: EventRepository with PDO CRUD and pagination
- [ ] REQ-28: Custom exceptions (StateTransitionException, ValidationException, NotFoundException)
- [ ] REQ-29: Router with full REST endpoints + JsonResponse envelope
- [ ] REQ-30: PHPUnit tests with data providers for all business logic
- [ ] REQ-31: .env configuration, dependency injection, no global state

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
