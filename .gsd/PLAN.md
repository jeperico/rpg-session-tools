# Implement Wyrmroll — Single-shot CLI Dice Roller

## Objective
Create `wyrmroll.php`, a procedural PHP 8.3 CLI script that reads dice notation via readline(), rolls dice, and prints formatted output with emoji markers for crits/fumbles.

## Files to touch
- `wyrmroll.php` — create (single-file procedural CLI script)

## Steps
1. Create `wyrmroll.php` with `declare(strict_types=1)` and a shebang-less PHP opening tag.
2. Define a `parseNotation(string $input): array|false` function that uses a regex (`/^(\d*)d(\d+)([+-]\d+)?$/i`) to extract count, faces, and modifier. Return associative array `['count' => int, 'faces' => int, 'modifier' => int]` or `false` on mismatch. Default count to 1 when omitted.
3. Define a `rollDice(int $count, int $faces): array` function that returns an array of `$count` random integers each in range [1, $faces] using `random_int()`.
4. Define a `formatResult(string $notation, array $rolls, int $faces, int $modifier): string` function that:
   - Formats each roll with 🎯 suffix if equal to `$faces` (crit) or 💀 suffix if equal to 1 (fumble).
   - Joins rolls in brackets comma-separated.
   - Appends modifier section (`+ N` or `- N`) only if modifier is non-zero.
   - Appends `= total`.
   - Returns full string: `🎲 <notation> → [rolls] [± mod] = total`.
5. Main flow (top-level):
   - Call `readline('🎲 Roll thy dice, adventurer: ')`. If result is `false`, print error and `exit(1)`.
   - Trim whitespace from input.
   - Call `parseNotation()`. If `false`, print error message (e.g., `"⚠️ The runes make no sense! Use notation like 3d6+2, d20, 2d8-1"`) and `exit(1)`.
   - Validate count > 0 and faces > 0. If invalid, print error and `exit(1)`.
   - Call `rollDice()`, then `formatResult()`, print result, and exit normally.
6. Ensure all functions have typed parameters and return types. No classes, no exceptions, no loops beyond the dice-rolling loop.

## Verification
```bash
# Syntax check
php -l wyrmroll.php

# Structural checks
grep -c "declare(strict_types=1)" wyrmroll.php   # expect: 1
grep -c "class " wyrmroll.php                     # expect: 0

# Happy path (interactive — pipe may cause readline to return empty/false)
echo "3d6+2" | php wyrmroll.php
# Should output: 🎲 3d6+2 → [x, y, z] + 2 = N

# Count defaults to 1
echo "d20" | php wyrmroll.php
# Should output: 🎲 d20 → [N] = N  (single die, no modifier section)

# Negative modifier
echo "2d8-1" | php wyrmroll.php
# Should output: 🎲 2d8-1 → [x, y] - 1 = N

# Invalid input — exit code 1
echo "invalid" | php wyrmroll.php; echo $?
# Should print error message and exit code 1

# Zero count — invalid
echo "0d6" | php wyrmroll.php; echo $?
# Should print error and exit code 1

# Zero faces — invalid
echo "3d0" | php wyrmroll.php; echo $?
# Should print error and exit code 1

# Empty input
echo "" | php wyrmroll.php; echo $?
# Should print error and exit code 1
```

## Rollback
```bash
rm -f wyrmroll.php
git checkout -- wyrmroll.php 2>/dev/null || true
```
