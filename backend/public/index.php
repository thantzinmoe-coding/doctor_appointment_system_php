<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Shared\Infrastructure\Http\CorsPolicy;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\Kernel;

$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$cors = CorsPolicy::fromEnvironment();
$cors->applyHeaders($origin);

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (str_starts_with($requestPath, '/DAS/')) {
    $requestPath = substr($requestPath, strlen('/DAS'));
}

try {
    $kernel = Kernel::boot();
    if ($kernel->router()->dispatch($method, $requestPath)) {
        return;
    }

    JsonResponse::error('Endpoint not found.', 404);
} catch (\Throwable $e) {
    error_log('Unhandled API exception: ' . $e->getMessage());
    JsonResponse::error('Internal server error.', 500);
}
