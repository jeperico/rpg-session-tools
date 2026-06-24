# Requirements

## v1 — Week 1: Wyrmroll (Dice Roller CLI)
- [ ] REQ-1: Parse dice notation strings (e.g., "3d6+2", "1d20", "2d20kh1")
- [ ] REQ-2: Roll dice pools with correct faces, apply modifiers, return individual results + total
- [ ] REQ-3: Support three roll modes: normal, advantage (keep highest), disadvantage (keep lowest)
- [ ] REQ-4: Track session rolls in array, calculate stats (total, average, crits, fumbles)
- [ ] REQ-5: Format output with Heredoc for chat copy-paste (emoji for crits/fumbles)
- [ ] REQ-6: Use match expressions to classify roll quality (Crit, Success, Mixed, Failure, Fumble)
- [ ] REQ-7: Handle invalid input gracefully with clear error messages (no exceptions)
- [ ] REQ-8: All functions declare parameter types and return types; strict_types in every file

## v2 — Week 2: Turnwarden (Initiative Tracker CLI)
- [ ] REQ-9: Combatant class with constructor promotion, readonly props, CombatantType enum
- [ ] REQ-10: StatusEffect and Condition system with duration tracking via HasConditions trait
- [ ] REQ-11: CombatRound class managing initiative order, turns, and rounds
- [ ] REQ-12: BossCombatant subclass with #[Override] on getDisplayName()
- [ ] REQ-13: Custom exceptions: InvalidTurnException, CombatantAlreadyAddedException
- [ ] REQ-14: HP management (takeDamage, heal, isAlive, isConscious)
- [ ] REQ-15: Formatted Heredoc output showing battle state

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
| Req   | Phase | Status  |
|-------|-------|---------|
| REQ-1 | —     | pending |
