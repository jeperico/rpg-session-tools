<?php

declare(strict_types=1);

namespace App\Auth;

class AuthService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly string $jwtSecret,
        private readonly int $jwtExpiry,
    ) {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS gm_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )');
    }

    public function register(string $username, string $password): array
    {
        if ($username === '' || $password === '' || mb_strlen($password) < 6) {
            throw new \InvalidArgumentException('Username required, password must be at least 6 characters');
        }

        $stmt = $this->pdo->prepare('SELECT id FROM gm_users WHERE username = :u');
        $stmt->execute([':u' => $username]);
        if ($stmt->fetch() !== false) {
            throw new \InvalidArgumentException('Username already exists');
        }

        $hash = password_hash($password, PASSWORD_ARGON2ID);
        $stmt = $this->pdo->prepare('INSERT INTO gm_users (username, password_hash) VALUES (:u, :h)');
        $stmt->execute([':u' => $username, ':h' => $hash]);

        return ['id' => (int) $this->pdo->lastInsertId(), 'username' => $username];
    }

    public function login(string $username, string $password): string
    {
        $stmt = $this->pdo->prepare('SELECT id, password_hash FROM gm_users WHERE username = :u');
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($user === false || !password_verify($password, $user['password_hash'])) {
            throw new \InvalidArgumentException('Invalid credentials');
        }

        return $this->generateToken((int) $user['id'], $username);
    }

    public function validateToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;

        $expectedSig = $this->base64UrlEncode(
            hash_hmac('sha256', "$headerB64.$payloadB64", $this->jwtSecret, true)
        );

        if (!hash_equals($expectedSig, $signatureB64)) {
            return null;
        }

        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        if ($payload === null || ($payload['exp'] ?? 0) < time()) {
            return null;
        }

        return $payload;
    }

    private function generateToken(int $userId, string $username): string
    {
        $header = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->base64UrlEncode(json_encode([
            'sub' => $userId,
            'username' => $username,
            'iat' => time(),
            'exp' => time() + $this->jwtExpiry,
        ]));

        $signature = $this->base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $this->jwtSecret, true)
        );

        return "$header.$payload.$signature";
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'), true) ?: '';
    }
}
