<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Domain\Service\RefreshTokenStoreInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;
use App\Shared\Infrastructure\Http\JwtService;

final class LogoutController
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly JwtAuthContext $auth,
        private readonly RefreshTokenStoreInterface $refreshTokens
    ) {
    }

    public function __invoke(): void
    {
        $rawToken = $this->auth->refreshTokenFromCookie();
        if ($rawToken !== null) {
            $claims = $this->jwt->verify($rawToken, 'refresh');
            if ($claims !== null && isset($claims['jti']) && is_string($claims['jti'])) {
                $this->refreshTokens->revoke($claims['jti']);
            }
        }

        $this->auth->clearRefreshCookie();

        JsonResponse::send([
            'status' => 'success',
            'message' => 'You have been logged out successfully.',
        ]);
    }
}
