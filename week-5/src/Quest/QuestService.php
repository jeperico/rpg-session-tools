<?php

declare(strict_types=1);

namespace App\Quest;

class QuestService
{
    public function __construct(private readonly QuestRepository $repo)
    {
    }

    public function generateRuneCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 4; $i++) {
                $code .= '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'[random_int(0, 35)];
            }
        } while ($this->repo->runeExists($code));
        return $code;
    }

    public function validateQuestData(array $data): array
    {
        $errors = [];
        if (empty($data['title']) || strlen((string) $data['title']) > 120) {
            $errors[] = 'title is required and max 120 characters';
        }
        if (empty($data['description']) || strlen((string) $data['description']) > 2000) {
            $errors[] = 'description is required and max 2000 characters';
        }
        if (!isset($data['reward_gold']) || (int) $data['reward_gold'] <= 0) {
            $errors[] = 'reward_gold must be greater than 0';
        }
        if (empty($data['danger_level']) || QuestDanger::tryFromName((string) $data['danger_level']) === null) {
            $errors[] = 'danger_level must be one of: Trivial, Dangerous, Lethal, Mythic';
        }
        if (empty($data['location']) || strlen((string) $data['location']) > 100) {
            $errors[] = 'location is required and max 100 characters';
        }
        return $errors;
    }

    public function createQuest(array $data, int $userId): array
    {
        $errors = $this->validateQuestData($data);
        if ($errors !== []) {
            throw new \InvalidArgumentException(implode('; ', $errors));
        }

        $runeCode = $this->generateRuneCode();
        return $this->repo->create(
            $runeCode,
            $data['title'],
            $data['description'],
            (int) $data['reward_gold'],
            $data['danger_level'],
            $data['location'],
            $userId,
        );
    }

    public function resolveQuest(string $runeCode): ?array
    {
        return $this->repo->findByRune($runeCode);
    }

    public function listQuests(int $userId): array
    {
        return $this->repo->findAll($userId);
    }

    public function deleteQuest(string $runeCode): bool
    {
        return $this->repo->delete($runeCode);
    }
}
