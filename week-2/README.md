# Turnwarden — The Combat Initiative Manager

## The Problem

Running combat encounters in tabletop RPGs means tracking initiative order, hit points, rounds, and whose turn it is — all at once. Pen and paper works, but online sessions over Discord or Zoom need something faster. You need a tool that handles the bookkeeping so you can focus on the narrative.

## The Solution

Turnwarden is a menu-driven CLI initiative tracker. Register combatants once, reuse them across multiple battles. Start a battle, assign initiative, and advance through turns — dead combatants are automatically skipped. Add reinforcements mid-fight, deal damage, heal, and end the battle when you're done. All in-memory, all from the terminal.

```
⚔️  === BATTLE: Dragon's Lair (Round 3) === ⚔️
Current turn: ⚔️ Aragorn
1. Next Turn
2. Damage Combatant
3. Heal Combatant
4. Add Reinforcement
5. Show Battle State
6. End Battle
```

## Getting Started

**Requirements:** PHP 8.3+

```bash
php week-2/turnwarden.php
```

### Main Menu

| Option | Action |
|--------|--------|
| 1 | Register a combatant (name, HP, speed, type) |
| 2 | Start a battle (select combatants, assign initiative) |
| 3 | List all registered combatants |
| 4 | Exit |

### Battle Menu

| Option | Action |
|--------|--------|
| 1 | Advance to next turn (skips dead combatants) |
| 2 | Deal damage to a combatant |
| 3 | Heal a combatant |
| 4 | Add a reinforcement from the registry |
| 5 | Show battle state (table with HP and initiative) |
| 6 | End battle (shows duration) |

Combatants persist in memory across battles but are lost when you close the terminal.

## Code Explanation

The project is split into 7 files, connected via `require` (no autoloading).

### `CombatantType.php` — Backed Enum

```php
enum CombatantType: string
{
    case Player = 'Player';
    case NPC = 'NPC';
    case Monster = 'Monster';
    case Boss = 'Boss';

    public function getIcon(): string { ... }
}
```

Each type has an emoji icon (⚔️, 🧙, 👹, 💀) used in display names.

### `Combatant.php` — Core Class

Uses constructor promotion and readonly properties:

```php
class Combatant
{
    public function __construct(
        public readonly string $name,
        public readonly int $maxHp,
        public int $currentHp,
        public int $speed,
        public CombatantType $type,
    ) {}
}
```

Methods:
- `takeDamage(int $amount)` — reduces HP, floors at 0
- `heal(int $amount)` — increases HP, caps at maxHp
- `isAlive()` — returns `currentHp > 0`
- `getDisplayName()` — returns icon + name (e.g., `⚔️ Aragorn`)

### `BossCombatant.php` — Inheritance + #[Override]

Extends `Combatant` and appends ★ to the display name:

```php
class BossCombatant extends Combatant
{
    #[Override]
    public function getDisplayName(): string
    {
        return parent::getDisplayName() . ' ★';
    }
}
```

### `Battle.php` — Turn Control & Round Tracking

Manages the combat encounter:
- `addCombatant(Combatant $c, int $initiative)` — adds and auto-sorts by initiative (descending). Throws `CombatantAlreadyAddedException` on duplicate names.
- `nextTurn()` — advances to the next alive combatant, increments round on wrap-around. Throws `InvalidTurnException` if all are dead.
- `getCurrentCombatant()` — who's up now
- `getRoundNumber()` — current round
- `end()` / `getDuration()` — marks end time, calculates duration string

### `InvalidTurnException.php` / `CombatantAlreadyAddedException.php`

Custom exceptions extending `RuntimeException` for domain-specific error handling.

### `turnwarden.php` — Entry Point

The main loop with two levels:
1. **Main menu** — register combatants, start battles, list registry
2. **Battle sub-menu** — turn control, damage/heal, reinforcements, state display

Utility functions:
- `prompt(string $message): string` — wraps `readline()` with trim
- `clearScreen(): void` — ANSI escape to clear terminal
- `pause(): void` — waits for Enter so you can read output before screen clears

## OOP Concepts Used

| Concept | Where |
|---------|-------|
| Constructor promotion | `Combatant` |
| Readonly properties | `$name`, `$maxHp`, `Battle::$name`, `Battle::$startedAt` |
| Backed Enum | `CombatantType` |
| Inheritance | `BossCombatant extends Combatant` |
| `#[Override]` attribute | `BossCombatant::getDisplayName()` |
| Custom exceptions | `InvalidTurnException`, `CombatantAlreadyAddedException` |
| `match` expression | Type selection, icon mapping |
| Typed properties/methods | Everywhere |
