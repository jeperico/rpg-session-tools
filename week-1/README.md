# Wyrmroll — The Dice Pool Engine

## The Problem

Every tabletop RPG session needs dice rolls. Whether it's a d20 for an attack, 3d6 for damage, or 2d8-1 for a spell — GMs and players constantly need quick, reliable rolls they can trust. Online sessions over Discord or Zoom make this worse: you need something fast that runs in a terminal and gives a clear, shareable result.

## The Solution

Wyrmroll is a single-shot CLI dice roller. Run it, type your notation, get your result, done. No setup, no dependencies, no session to manage. It marks critical hits (🎯) and fumbles (💀) so you can spot them instantly.

```
🎲 Roll thy dice, adventurer: 3d6+2
🎲 3d6+2 → [4, 6🎯, 1💀] + 2 = 13
```

## Getting Started

**Requirements:** PHP 8.3+

```bash
php week-1/wyrmroll.php
```

Type a dice notation when prompted:

| Notation | Meaning |
|----------|---------|
| `d20` | Roll 1 twenty-sided die |
| `3d6` | Roll 3 six-sided dice |
| `2d8+3` | Roll 2 eight-sided dice, add 3 |
| `1d12-1` | Roll 1 twelve-sided die, subtract 1 |

The count is optional — `d20` equals `1d20`.

Invalid input (like `abc`, `0d6`, or `3d0`) prints an error and exits with code 1.

## Code Explanation

The script is procedural PHP (~78 lines) with three functions and a main flow.

### `parseNotation(string $input): array|false`

Uses a regex to extract the three parts of dice notation:

```
/^(\d*)d(\d+)([+-]\d+)?$/i
```

- `(\d*)` — count (optional, defaults to 1)
- `d(\d+)` — number of faces
- `([+-]\d+)?` — modifier (optional, defaults to 0)

Returns an associative array `['count', 'faces', 'modifier']` or `false` if the input doesn't match.

### `rollDice(int $count, int $faces): array`

Rolls `$count` dice using `random_int(1, $faces)` — cryptographically secure random numbers. Returns an array of individual results.

### `formatResult(string $notation, array $rolls, int $faces, int $modifier): string`

Builds the output string. Each roll gets an emoji suffix:
- `🎯` if it equals the max face value (critical)
- `💀` if it equals 1 (fumble)

The modifier is shown as `+ N` or `- N` only when non-zero.

### Main flow

1. `readline()` prompts for input
2. Validate: not empty, matches notation regex, count > 0, faces > 0
3. Roll the dice
4. Print formatted result and exit

Any validation failure prints a message and calls `exit(1)`.
