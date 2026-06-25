<?php

declare(strict_types=1);

namespace App\Dice;

class DiceService
{
    public function __construct(private readonly DiceRepository $repo)
    {
    }

    public function parseNotation(string $notation): ?array
    {
        if (!preg_match('/^(\d+)d(\d+)([+-]\d+)?$/', strtolower(trim($notation)), $m)) {
            return null;
        }

        return [
            'count' => (int) $m[1],
            'sides' => (int) $m[2],
            'modifier' => isset($m[3]) ? (int) $m[3] : 0,
        ];
    }

    public function roll(string $notation, int $userId): array
    {
        $parsed = $this->parseNotation($notation);
        if ($parsed === null) {
            throw new \InvalidArgumentException('Invalid dice notation. Use format like 2d6+3');
        }

        $results = [];
        for ($i = 0; $i < $parsed['count']; $i++) {
            $results[] = random_int(1, $parsed['sides']);
        }

        $total = array_sum($results) + $parsed['modifier'];
        $formatted = $notation . ' → [' . implode(', ', $results) . ']'
            . ($parsed['modifier'] !== 0 ? ($parsed['modifier'] > 0 ? '+' : '') . $parsed['modifier'] : '')
            . ' = ' . $total;

        $saved = $this->repo->save($userId, $notation, $results, $parsed['modifier'], $total);
        $saved['formatted'] = $formatted;

        return $saved;
    }
}
