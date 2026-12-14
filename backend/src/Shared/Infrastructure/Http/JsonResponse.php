<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

/**
 * Standardized JSON HTTP response emitter.
 */
final class JsonResponse
{
    /** @param array<string, mixed>|list<mixed> $data */
    public static function send(array $data, int $statusCode = 200): void
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @param array<string, mixed> $extra */
    public static function error(string $message, int $statusCode = 400, array $extra = []): void
    {
        self::send(array_merge([
            'status' => 'error',
            'message' => $message,
        ], $extra), $statusCode);
    }
}
