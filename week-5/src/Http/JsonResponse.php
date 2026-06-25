<?php

declare(strict_types=1);

namespace App\Http;

class JsonResponse
{
    public static function send(?array $data = null, ?string $error = null, int $status = 200, ?array $meta = null): never
    {
        http_response_code($status);
        header('Content-Type: application/json');

        $body = [
            'success' => $status >= 200 && $status < 300,
            'data' => $data,
            'error' => $error,
        ];

        if ($meta !== null) {
            $body['meta'] = $meta;
        }

        echo json_encode($body, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
