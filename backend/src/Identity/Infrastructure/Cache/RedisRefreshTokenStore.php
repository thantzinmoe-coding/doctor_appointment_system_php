<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Cache;

use App\Identity\Domain\Service\RefreshTokenStoreInterface;
use App\Shared\Infrastructure\Cache\RedisClient;

/**
 * Redis-backed refresh token registry enabling rotation and logout revocation.
 */
final class RedisRefreshTokenStore implements RefreshTokenStoreInterface
{
    private const KEY_PREFIX = 'das:refresh:';

    public function __construct(
        private readonly RedisClient $redis
    ) {
    }

    public function store(
        string $jti,
        int $actorId,
        string $role,
        string $email,
        ?int $hospitalId,
        int $ttlSeconds
    ): void {
        $payload = json_encode([
            'actorId' => $actorId,
            'role' => $role,
            'email' => $email,
            'hospitalId' => $hospitalId,
        ]);

        if (is_string($payload)) {
            $this->redis->setEx($this->key($jti), max(60, $ttlSeconds), $payload);
        }
    }

    public function find(string $jti): ?array
    {
        $raw = $this->redis->get($this->key($jti));
        if ($raw === null) {
            return null;
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return null;
        }

        $actorId = isset($data['actorId']) && is_numeric($data['actorId']) ? (int) $data['actorId'] : 0;
        $role = isset($data['role']) && is_string($data['role']) ? $data['role'] : '';
        $email = isset($data['email']) && is_string($data['email']) ? $data['email'] : '';
        $hospitalId = isset($data['hospitalId']) && is_numeric($data['hospitalId']) ? (int) $data['hospitalId'] : null;

        if ($actorId <= 0 || $role === '' || $email === '') {
            return null;
        }

        return [
            'actorId' => $actorId,
            'role' => $role,
            'email' => $email,
            'hospitalId' => $hospitalId,
        ];
    }

    public function revoke(string $jti): void
    {
        if ($jti !== '') {
            $this->redis->del($this->key($jti));
        }
    }

    private function key(string $jti): string
    {
        return self::KEY_PREFIX . hash('sha256', $jti);
    }
}
