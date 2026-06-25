<?php
declare(strict_types=1);

class QuestController
{
    public static function create(): never
    {
        $payload = self::requireAuth();
        $body = getRequestBody();
        if (!json_validate($body)) {
            jsonResponse(400, null, 'Invalid JSON');
        }
        $data = json_decode($body, true);
        $errors = QuestService::validateQuestData($data);
        if ($errors !== []) {
            jsonResponse(400, null, implode('; ', $errors));
        }
        $repo = new QuestRepository();
        $rune = QuestService::generateRuneCode($repo);
        $quest = $repo->createQuest(
            $rune,
            (string) $data['title'],
            (string) $data['description'],
            (int) $data['reward_gold'],
            (string) $data['danger_level'],
            (string) $data['location'],
            (int) $payload['sub']
        );
        jsonResponse(201, $quest);
    }

    public static function list(): never
    {
        $repo = new QuestRepository();
        jsonResponse(200, $repo->findAllQuests());
    }

    public static function resolve(string $runeCode): never
    {
        $repo = new QuestRepository();
        $quest = $repo->findQuestByRune($runeCode);
        if ($quest === null) {
            jsonResponse(404, null, 'Quest not found');
        }
        $repo->incrementAcceptCount($runeCode);
        $quest['accept_count'] = (int) $quest['accept_count'] + 1;
        jsonResponse(200, $quest);
    }

    public static function delete(string $runeCode): never
    {
        $payload = self::requireAuth();
        $repo = new QuestRepository();
        $quest = $repo->findQuestByRune($runeCode);
        if ($quest === null) {
            jsonResponse(404, null, 'Quest not found');
        }
        if ((int) $quest['created_by'] !== (int) $payload['sub']) {
            jsonResponse(403, null, 'Forbidden: not quest owner');
        }
        $repo->deleteQuest($runeCode);
        jsonResponse(200, ['message' => 'Quest deleted']);
    }

    private static function requireAuth(): array
    {
        $token = getAuthToken();
        if ($token === null) {
            jsonResponse(401, null, 'Authorization required');
        }
        $payload = AuthService::validateToken($token);
        if ($payload === null) {
            jsonResponse(401, null, 'Invalid or expired token');
        }
        return $payload;
    }
}
