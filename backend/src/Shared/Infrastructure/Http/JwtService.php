<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use RuntimeException;

/**
 * Zero-dependency HS256 JWT signer & verifier for stateless SPA authentication.
 */
final class JwtService
{
    private const DEFAULT_ACCESS_TTL = 900;     // 15 minutes
    private const DEFAULT_REFRESH_TTL = 604800; // 7 days
    private const DEV_FALLBACK_SECRET = 'das-local-dev-jwt-secret-change-in-production-32chars';

    public function __construct(
        private readonly string $secret,
        private readonly int $accessTtlSeconds = self::DEFAULT_ACCESS_TTL,
        private readonly int $refreshTtlSeconds = self::DEFAULT_REFRESH_TTL
    ) {
        if ($this->secret === '') {
            throw new RuntimeException('JWT_SECRET must not be empty.');
        }
    }

    public static function fromEnvironment(): self
    {
        $secret = getenv('JWT_SECRET');
        $secretStr = is_string($secret) ? trim($secret) : '';
        $appEnv = strtolower(trim((string) (getenv('APP_ENV') ?: 'local')));

        if ($secretStr === '') {
            if ($appEnv === 'production') {
                throw new RuntimeException('JWT_SECRET environment variable must be configured in production.');
            }
            $secretStr = self::DEV_FALLBACK_SECRET;
        }

        $accessTtl = getenv('JWT_ACCESS_TTL');
        $refreshTtl = getenv('JWT_REFRESH_TTL');

        return new self(
            $secretStr,
            is_string($accessTtl) && is_numeric($accessTtl) ? max(60, (int) $accessTtl) : self::DEFAULT_ACCESS_TTL,
            is_string($refreshTtl) && is_numeric($refreshTtl) ? max(300, (int) $refreshTtl) : self::DEFAULT_REFRESH_TTL
        );
    }

    public function accessTtlSeconds(): int
    {
        return $this->accessTtlSeconds;
    }

    public function refreshTtlSeconds(): int
    {
        return $this->refreshTtlSeconds;
    }

    /**
     * @param array{actorId:int, role:string, email:string, hospitalId?:?int} $actor
     */
    public function issueAccessToken(array $actor): string
    {
        $now = time();
        $jti = bin2hex(random_bytes(16));
        $payload = [
            'iss' => 'das-api',
            'iat' => $now,
            'exp' => $now + $this->accessTtlSeconds,
            'jti' => $jti,
            'type' => 'access',
            'sub' => $actor['actorId'],
            'role' => $actor['role'],
            'email' => $actor['email'],
            'hospitalId' => $actor['hospitalId'] ?? null,
        ];

        return $this->encode($payload);
    }

    /**
     * @param array{actorId:int, role:string, email:string, hospitalId?:?int} $actor
     * @return array{token:string, jti:string, ttl:int}
     */
    public function issueRefreshToken(array $actor): array
    {
        $now = time();
        $jti = bin2hex(random_bytes(16));
        $payload = [
            'iss' => 'das-api',
            'iat' => $now,
            'exp' => $now + $this->refreshTtlSeconds,
            'jti' => $jti,
            'type' => 'refresh',
            'sub' => $actor['actorId'],
            'role' => $actor['role'],
            'email' => $actor['email'],
            'hospitalId' => $actor['hospitalId'] ?? null,
        ];

        return [
            'token' => $this->encode($payload),
            'jti' => $jti,
            'ttl' => $this->refreshTtlSeconds,
        ];
    }

    /** @return array<string, mixed>|null */
    public function verify(string $token, string $expectedType = 'access'): ?array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            return null;
        }

        [$encodedHeader, $encodedPayload, $encodedSig] = $parts;
        $headerJson = self::base64UrlDecode($encodedHeader);
        $payloadJson = self::base64UrlDecode($encodedPayload);
        $sig = self::base64UrlDecode($encodedSig);

        if ($headerJson === null || $payloadJson === null || $sig === null) {
            return null;
        }

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);
        if (!is_array($header) || !is_array($payload)) {
            return null;
        }

        if (($header['alg'] ?? '') !== 'HS256' || ($header['typ'] ?? '') !== 'JWT') {
            return null;
        }

        $expectedSig = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $this->secret, true);
        if (!hash_equals($expectedSig, $sig)) {
            return null;
        }

        $exp = $payload['exp'] ?? null;
        if (!is_int($exp) && !is_float($exp)) {
            return null;
        }
        if ((int) $exp < time()) {
            return null;
        }

        if (($payload['type'] ?? '') !== $expectedType) {
            return null;
        }

        return $payload;
    }

    /** @param array<string, mixed> $payload */
    private function encode(array $payload): string
    {
        $headerJson = (string) json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES);
        $payloadJson = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $encodedHeader = self::base64UrlEncode($headerJson);
        $encodedPayload = self::base64UrlEncode($payloadJson);
        $signature = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $this->secret, true);

        return $encodedHeader . '.' . $encodedPayload . '.' . self::base64UrlEncode($signature);
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): ?string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? null : $decoded;
    }
}
