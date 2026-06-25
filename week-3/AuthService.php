<?php
declare(strict_types=1);

class AuthService
{
    public static function hashPassword(string $pw): string
    {
        return password_hash($pw, PASSWORD_ARGON2ID);
    }

    public static function verifyPassword(string $pw, string $hash): bool
    {
        return password_verify($pw, $hash);
    }

    public static function createToken(int $userId, string $username): string
    {
        $header = self::base64urlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::base64urlEncode(json_encode([
            'sub' => $userId,
            'username' => $username,
            'iat' => time(),
            'exp' => time() + JWT_EXPIRY,
        ]));
        $signature = self::base64urlEncode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
        return "$header.$payload.$signature";
    }

    public static function validateToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [$header, $payload, $signature] = $parts;
        $expected = self::base64urlEncode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
        if (!hash_equals($expected, $signature)) return null;
        $data = json_decode(self::base64urlDecode($payload), true);
        if (!$data || ($data['exp'] ?? 0) < time()) return null;
        return $data;
    }

    private static function base64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64urlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
