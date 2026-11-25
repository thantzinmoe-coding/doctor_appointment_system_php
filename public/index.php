<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Shared\Infrastructure\Http\Kernel;

$request = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($request === '' || $request === '/DAS' || $request === '/DAS/') {
    header('Location: /DAS/Home');
    exit;
}

$kernel = Kernel::boot();
if ($kernel->router()->dispatch($request)) {
    return;
}

http_response_code(404);
require dirname(__DIR__) . '/src/Shared/Presentation/Http/View/errors/404.php';
