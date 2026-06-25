<?php
declare(strict_types=1);

class QuestService
{
    public static function generateRuneCode(QuestRepository $repo): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 4; $i++) {
                $code .= '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'[random_int(0, 35)];
            }
        } while ($repo->runeExists($code));
        return $code;
    }

    public static function validateQuestData(array $data): array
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
}
