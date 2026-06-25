<?php

declare(strict_types=1);

function parseNotation(string $input): array|false
{
    if (!preg_match('/^(\d*)d(\d+)([+-]\d+)?$/i', $input, $matches)) {
        return false;
    }

    return [
        'count' => $matches[1] === '' ? 1 : (int) $matches[1],
        'faces' => (int) $matches[2],
        'modifier' => isset($matches[3]) ? (int) $matches[3] : 0,
    ];
}

function rollDice(int $count, int $faces): array
{
    $rolls = [];
    for ($i = 0; $i < $count; $i++) {
        $rolls[] = random_int(1, $faces);
    }
    return $rolls;
}

function formatResult(string $notation, array $rolls, int $faces, int $modifier): string
{
    $formatted = array_map(function (int $roll) use ($faces): string {
        if ($roll === $faces) {
            return $roll . '🎯';
        }
        if ($roll === 1) {
            return $roll . '💀';
        }
        return (string) $roll;
    }, $rolls);

    $total = array_sum($rolls) + $modifier;
    $result = '🎲 ' . $notation . ' → [' . implode(', ', $formatted) . ']';

    if ($modifier > 0) {
        $result .= ' + ' . $modifier;
    } elseif ($modifier < 0) {
        $result .= ' - ' . abs($modifier);
    }

    return $result . ' = ' . $total;
}

$input = readline('🎲 Roll thy dice, adventurer: ');

if ($input === false) {
    echo "⚠️ No input received!\n";
    exit(1);
}

$input = trim($input);

if ($input === '') {
    echo "⚠️ The runes make no sense! Use notation like 3d6+2, d20, 2d8-1\n";
    exit(1);
}

$parsed = parseNotation($input);

if ($parsed === false) {
    echo "⚠️ The runes make no sense! Use notation like 3d6+2, d20, 2d8-1\n";
    exit(1);
}

if ($parsed['count'] <= 0 || $parsed['faces'] <= 0) {
    echo "⚠️ Count and faces must be greater than zero!\n";
    exit(1);
}

$rolls = rollDice($parsed['count'], $parsed['faces']);
echo formatResult($input, $rolls, $parsed['faces'], $parsed['modifier']) . "\n";
