<?php
declare(strict_types=1);

class AuthController
{
    public static function register(): never
    {
        $body = getRequestBody();
        if (!json_validate($body)) {
            jsonResponse(400, null, 'Invalid JSON');
        }
        $data = json_decode($body, true);
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        if (strlen($username) < 3) {
            jsonResponse(400, null, 'Username must be at least 3 characters');
        }
        if (strlen($password) < 4) {
            jsonResponse(400, null, 'Password must be at least 4 characters');
        }
        $repo = new QuestRepository();
        if ($repo->findUserByUsername($username) !== null) {
            jsonResponse(409, null, 'Username already exists');
        }
        $hash = AuthService::hashPassword($password);
        $id = $repo->createUser($username, $hash);
        jsonResponse(201, ['id' => $id, 'username' => $username]);
    }

    public static function login(): never
    {
        $body = getRequestBody();
        if (!json_validate($body)) {
            jsonResponse(400, null, 'Invalid JSON');
        }
        $data = json_decode($body, true);
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $repo = new QuestRepository();
        $user = $repo->findUserByUsername($username);
        if ($user === null || !AuthService::verifyPassword($password, $user['password_hash'])) {
            jsonResponse(401, null, 'Invalid credentials');
        }
        $token = AuthService::createToken((int) $user['id'], $user['username']);
        jsonResponse(200, ['token' => $token]);
    }
}
