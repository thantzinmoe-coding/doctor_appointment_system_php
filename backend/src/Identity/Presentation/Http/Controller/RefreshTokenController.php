<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Domain\Service\RefreshTokenStoreInterface;
use App\Identity\Presentation\Http\Support\AuthResponseBuilder;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;
use App\Shared\Infrastructure\Http\JwtService;

final class RefreshTokenController
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly JwtAuthContext $auth,
        private readonly RefreshTokenStoreInterface $refreshTokens,
        private readonly AuthResponseBuilder $authResponse
    ) {
    }

    public function __invoke(): void
    {
        $rawToken = $this->auth->refreshTokenFromCookie();
        if ($rawToken === null) {
            JsonResponse::error('Missing refresh token.', 401);
            return;
        }

        $claims = $this->jwt->verify($rawToken, 'refresh');
        if ($claims === null || !isset($claims['jti']) || !is_string($claims['jti'])) {
            $this->auth->clearRefreshCookie();
            JsonResponse::error('Invalid or expired refresh token.', 401);
            return;
        }

        $jti = $claims['jti'];
        $stored = $this->refreshTokens->find($jti);
        if ($stored === null) {
            $this->auth->clearRefreshCookie();
            JsonResponse::error('Refresh token has been revoked.', 401);
            return;
        }

        $this->refreshTokens->revoke($jti);

        $profile = $this->authResponse->resolveActorProfile(
            $stored['role'],
            $stored['actorId'],
            $stored['email'],
            $stored['hospitalId']
        );

        if ($profile === null) {
            $this->auth->clearRefreshCookie();
            JsonResponse::error('Account no longer exists.', 401);
            return;
        }

        $this->authResponse->respondWithTokens($profile);
    }
}
