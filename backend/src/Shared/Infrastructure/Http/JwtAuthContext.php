<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

/**
 * Stateless per-request authentication context backed by HS256 Bearer JWTs
 * and HttpOnly refresh cookies.
 */
final class JwtAuthContext
{
    public const REFRESH_COOKIE_NAME = 'das_refresh_token';

    /** @var array{actorId:int, role:string, email:string, hospitalId:?int}|null|false */
    private array|null|false $cachedActor = false;

    public function __construct(
        private readonly JwtService $jwt,
        private readonly JsonRequest $request
    ) {
    }

    public function reset(): void
    {
        $this->cachedActor = false;
    }

    /** @return array{actorId:int, role:string, email:string, hospitalId:?int}|null */
    public function actor(): ?array
    {
        if ($this->cachedActor !== false) {
            return $this->cachedActor;
        }

        $token = $this->request->bearerToken();
        if ($token === null) {
            $this->cachedActor = null;
            return null;
        }

        $claims = $this->jwt->verify($token, 'access');
        if ($claims === null) {
            $this->cachedActor = null;
            return null;
        }

        $actorId = isset($claims['sub']) && is_numeric($claims['sub']) ? (int) $claims['sub'] : 0;
        $role = isset($claims['role']) && is_string($claims['role']) ? $claims['role'] : '';
        $email = isset($claims['email']) && is_string($claims['email']) ? $claims['email'] : '';
        $hospitalId = isset($claims['hospitalId']) && is_numeric($claims['hospitalId']) ? (int) $claims['hospitalId'] : null;

        if ($actorId <= 0 || $role === '' || $email === '') {
            $this->cachedActor = null;
            return null;
        }

        $this->cachedActor = [
            'actorId' => $actorId,
            'role' => $role,
            'email' => $email,
            'hospitalId' => $hospitalId,
        ];

        return $this->cachedActor;
    }

    public function isAuthenticated(): bool
    {
        return $this->actor() !== null;
    }

    public function role(): ?string
    {
        return $this->actor()['role'] ?? null;
    }

    public function actorId(): ?int
    {
        return $this->actor()['actorId'] ?? null;
    }

    public function userId(): ?int
    {
        $actor = $this->actor();
        return ($actor !== null && $actor['role'] === 'user') ? $actor['actorId'] : null;
    }

    public function doctorId(): ?int
    {
        $actor = $this->actor();
        return ($actor !== null && $actor['role'] === 'doctor') ? $actor['actorId'] : null;
    }

    public function hospitalId(): ?int
    {
        $actor = $this->actor();
        return ($actor !== null && $actor['role'] === 'hospital') ? $actor['hospitalId'] : null;
    }

    public function email(): ?string
    {
        return $this->actor()['email'] ?? null;
    }

    /** @return array{actorId:int, role:string, email:string, hospitalId:?int}|null */
    public function requireAuthenticated(): ?array
    {
        $actor = $this->actor();
        if ($actor === null) {
            JsonResponse::error('Authentication required.', 401);
            return null;
        }
        return $actor;
    }

    /** @return array{actorId:int, role:string, email:string, hospitalId:?int}|null */
    public function requireRole(string ...$allowedRoles): ?array
    {
        $actor = $this->requireAuthenticated();
        if ($actor === null) {
            return null;
        }

        if (!in_array($actor['role'], $allowedRoles, true)) {
            JsonResponse::error('Forbidden: insufficient permissions.', 403);
            return null;
        }

        return $actor;
    }

    public function refreshTokenFromCookie(): ?string
    {
        return $this->request->cookie(self::REFRESH_COOKIE_NAME);
    }

    public function setRefreshCookie(string $refreshToken, int $ttlSeconds): void
    {
        if (headers_sent()) {
            return;
        }

        setcookie(self::REFRESH_COOKIE_NAME, $refreshToken, $this->cookieOptions(time() + $ttlSeconds));
    }

    public function clearRefreshCookie(): void
    {
        if (headers_sent()) {
            return;
        }

        setcookie(self::REFRESH_COOKIE_NAME, '', $this->cookieOptions(time() - 3600));
    }

    /**
     * @return array{expires:int, path:string, secure:bool, httponly:bool, samesite:string}
     */
    private function cookieOptions(int $expires): array
    {
        $isHttps = $this->request->isHttps();
        $appEnv = strtolower(trim((string) (getenv('APP_ENV') ?: 'local')));
        $envSameSite = strtolower(trim((string) (getenv('COOKIE_SAMESITE') ?: '')));

        $sameSite = match ($envSameSite) {
            'none' => 'None',
            'lax' => 'Lax',
            'strict' => 'Strict',
            default => ($isHttps || $appEnv === 'production') ? 'None' : 'Lax',
        };

        // Browsers require Secure=true whenever SameSite=None
        $secure = $sameSite === 'None' ? true : $isHttps;

        return [
            'expires' => $expires,
            'path' => '/api/auth',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ];
    }
}
