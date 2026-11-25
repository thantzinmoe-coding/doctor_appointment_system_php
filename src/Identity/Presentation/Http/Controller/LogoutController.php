<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Shared\Infrastructure\Http\SessionAuthContext;

final class LogoutController
{
    public function __construct(
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->auth->destroy();

        if ($method === 'POST') {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'message' => 'You have been logged out successfully.',
            ]);
            return;
        }

        header('Location: /DAS/Home');
    }
}
