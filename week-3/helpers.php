<?php
declare(strict_types=1);

function jsonResponse(int $status, mixed $data, ?string $error = null): never
{
    http_response_code($status);
    echo json_encode(['success' => $error === null, 'data' => $data, 'error' => $error]);
    exit;
}

function getRequestBody(): string
{
    return file_get_contents('php://input');
}

function getAuthToken(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
        return $matches[1];
    }
    return null;
}
