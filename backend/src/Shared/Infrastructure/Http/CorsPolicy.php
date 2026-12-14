<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

/**
 * Evaluates and applies CORS headers for decoupled frontend-backend SPA integration.
 *
 * Supports comma-separated origins in CORS_ALLOWED_ORIGIN, trailing-slash normalization,
 * exact origin matching, wildcard "*", and subdomain patterns such as "https://*.workers.dev".
 */
final class CorsPolicy
{
    /** @param list<string> $allowedOrigins */
    public function __construct(
        private readonly array $allowedOrigins
    ) {
    }

    public static function fromEnvironment(): self
    {
        $raw = getenv('CORS_ALLOWED_ORIGIN');
        if (is_string($raw) && trim($raw) !== '') {
            $origins = [];
            foreach (explode(',', $raw) as $entry) {
                $normalized = self::normalizeOrigin($entry);
                if ($normalized !== '') {
                    $origins[] = $normalized;
                }
            }
            return new self($origins);
        }

        $appEnv = strtolower(trim((string) (getenv('APP_ENV') ?: 'local')));
        if ($appEnv === 'production') {
            return new self([]);
        }

        return new self([
            'http://localhost:5173',
            'http://127.0.0.1:5173',
        ]);
    }

    /** @return list<string> */
    public function allowedOrigins(): array
    {
        return $this->allowedOrigins;
    }

    public function isOriginAllowed(string $origin): bool
    {
        $normalizedOrigin = self::normalizeOrigin($origin);
        if ($normalizedOrigin === '') {
            return false;
        }

        foreach ($this->allowedOrigins as $allowed) {
            if ($allowed === '*' || $allowed === $normalizedOrigin) {
                return true;
            }
            if (str_contains($allowed, '*') && self::matchesWildcardPattern($allowed, $normalizedOrigin)) {
                return true;
            }
        }

        return false;
    }

    public function applyHeaders(string $origin): bool
    {
        if (!headers_sent()) {
            header('Vary: Origin');
        }

        $normalizedOrigin = self::normalizeOrigin($origin);
        if ($normalizedOrigin === '' || !$this->isOriginAllowed($normalizedOrigin)) {
            return false;
        }

        if (!headers_sent()) {
            header('Access-Control-Allow-Origin: ' . $normalizedOrigin);
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept, X-Requested-With');
            header('Access-Control-Max-Age: 86400');
        }

        return true;
    }

    private static function normalizeOrigin(string $origin): string
    {
        return rtrim(trim($origin), '/');
    }

    private static function matchesWildcardPattern(string $pattern, string $origin): bool
    {
        // Only allow host-level wildcard patterns such as "https://*.workers.dev"
        if (preg_match('#^(https?)://\*\.([a-z0-9.-]+(?::\d+)?)$#i', $pattern, $m) !== 1) {
            return false;
        }

        $scheme = strtolower($m[1]);
        $suffix = preg_quote(strtolower($m[2]), '#');
        $regex = '#^' . $scheme . '://[a-z0-9-]+(?:\.[a-z0-9-]+)*\.' . $suffix . '$#i';

        return preg_match($regex, $origin) === 1;
    }
}
