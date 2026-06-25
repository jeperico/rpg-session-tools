# Implement Week 2: Turnwarden — Combat Initiative Manager (OOP CLI)

## Objective

Create a menu-driven OOP CLI initiative tracker in PHP 8.3 with Combatant/BossCombatant classes, Battle management, custom exceptions, turn advancement that skips dead combatants, and combatants persisting in memory across battles.

## Files to touch

- `week-2/CombatantType.php` — create
- `week-2/InvalidTurnException.php` — create
- `week-2/CombatantAlreadyAddedException.php` — create
- `week-2/Combatant.php` — create
- `week-2/BossCombatant.php` — create
- `week-2/Battle.php` — create
- `week-2/turnwarden.php` — create

## Steps

### 1. Create `week-2/CombatantType.php`

Backed enum with `string` type. Cases: `Player`, `NPC`, `Monster`, `Boss`. Method `getIcon(): string` using `match($this)` returning ⚔️, 🧙, 👹, 💀 respectively.

### 2. Create `week-2/InvalidTurnException.php`

`class InvalidTurnException extends \RuntimeException {}` — no additional methods needed.

### 3. Create `week-2/CombatantAlreadyAddedException.php`

`class CombatantAlreadyAddedException extends \RuntimeException {}` — no additional methods needed.

### 4. Create `week-2/Combatant.php`

Constructor promotion: `readonly string $name`, `readonly int $maxHp`, `int $currentHp`, `int $speed`, `CombatantType $type`. Requires `CombatantType.php`.

Methods:
- `takeDamage(int $amount): void` — clamp currentHp to 0 minimum
- `heal(int $amount): void` — clamp currentHp to maxHp maximum
- `isAlive(): bool` — return `$this->currentHp > 0`
- `getDisplayName(): string` — return `$this->type->getIcon() . ' ' . $this->name`

### 5. Create `week-2/BossCombatant.php`

Extends `Combatant`. Requires `Combatant.php`.

`#[Override]` on `getDisplayName(): string` — calls `parent::getDisplayName() . ' ★'`.

### 6. Create `week-2/Battle.php`

Requires `Combatant.php`, `InvalidTurnException.php`, `CombatantAlreadyAddedException.php`.

Properties:
- `readonly string $name`
- `readonly DateTimeImmutable $startedAt` (set in constructor)
- `?DateTimeImmutable $endedAt = null`
- `array $combatants = []` — stores `array{combatant: Combatant, initiative: int}`
- `int $currentTurnIndex = 0`
- `int $roundNumber = 1`

Methods:
- `addCombatant(Combatant $combatant, int $initiative): void` — check for duplicate name, throw `CombatantAlreadyAddedException` if found, then append and sort by initiative descending
- `nextTurn(): Combatant` — increment index, wrap (increment round on wrap), skip dead, throw `InvalidTurnException` if all dead. Return current combatant.
- `getCurrentCombatant(): Combatant` — return combatant at current index
- `getRoundNumber(): int`
- `getCombatants(): array` — return the entries array
- `end(): void` — set `$endedAt = new DateTimeImmutable()`
- `isEnded(): bool`
- `getDuration(): string` — human-readable diff between startedAt and endedAt

### 7. Create `week-2/turnwarden.php`

Entry point. Requires all 6 files via `require __DIR__ . '/...'`.

Global state: `$registry = []` (array of Combatant objects persisting across battles).

**Main menu loop** (while true + readline):
```
⚔️  === TURNWARDEN === ⚔️
1. Register Combatant
2. Start Battle
3. List Combatants
4. Exit
```

Option 1 — Register: prompt name, maxHp, speed, type (1-4 mapping to enum). If Boss, instantiate BossCombatant. Validate: non-empty name, hp>0, speed>0. Add to `$registry`.

Option 2 — Start Battle: require at least 2 registered combatants. Prompt battle name. Display numbered list of registry, prompt which to include (comma-separated numbers). For each selected, prompt initiative (int). Create Battle, add combatants. Enter battle sub-menu.

Option 3 — List: display all registered combatants with icon, name, HP, speed.

Option 4 — Exit: print farewell, `exit(0)`.

**Battle sub-menu loop**:
```
⚔️  === BATTLE: {name} (Round {n}) === ⚔️
Current turn: {displayName}
1. Next Turn
2. Damage Combatant
3. Heal Combatant
4. Add Reinforcement
5. Show Battle State
6. End Battle
```

Option 1: call `$battle->nextTurn()`, catch `InvalidTurnException` and display message.

Option 2: show numbered combatant list, prompt selection + damage amount, call `takeDamage()`.

Option 3: show numbered alive combatants, prompt selection + heal amount, call `heal()`.

Option 4: show registry combatants not in battle, prompt selection + initiative. Catch `CombatantAlreadyAddedException`.

Option 5: display full turn order table — marker `▶` on current turn, HP as `{current}/{max}`, dead shown as `💀 DEAD`.

Option 6: call `$battle->end()`, display duration, return to main menu.

## Verification

### Syntax checks
```bash
php -l week-2/CombatantType.php
php -l week-2/InvalidTurnException.php
php -l week-2/CombatantAlreadyAddedException.php
php -l week-2/Combatant.php
php -l week-2/BossCombatant.php
php -l week-2/Battle.php
php -l week-2/turnwarden.php
```

### Structural checks (grep/read)
- Every `.php` file in `week-2/` contains `declare(strict_types=1)`
- `CombatantType.php` contains `enum CombatantType` with cases Player, NPC, Monster, Boss and method `getIcon(): string`
- `BossCombatant.php` contains `#[Override]` and `extends Combatant`
- `Battle.php` contains `throw new InvalidTurnException` and `throw new CombatantAlreadyAddedException`
- `Combatant.php` contains `readonly string $name` and `readonly int $maxHp`
- `turnwarden.php` contains `require __DIR__` for all 6 dependency files

### Functional tests (piped input)
```bash
# Happy path: register a combatant and exit
printf '1\nGoblin\n20\n5\n3\n4\n' | php week-2/turnwarden.php

# Happy path: register 2 combatants, start battle, show state, end battle, exit
printf '1\nAragon\n30\n4\n1\n1\nGoblin\n20\n5\n3\n2\nBattle1\n1,2\n15\n10\n5\n6\n4\n' | php week-2/turnwarden.php

# Edge case: try to start battle with no combatants
printf '2\n4\n' | php week-2/turnwarden.php

# List combatants when empty
printf '3\n4\n' | php week-2/turnwarden.php
```

### Error path tests
```bash
# Invalid menu choice
printf '9\n4\n' | php week-2/turnwarden.php

# Register with invalid HP (0)
printf '1\nBadGuy\n0\n5\n3\n4\n' | php week-2/turnwarden.php
```

## Rollback

```bash
rm -rf week-2/
```
