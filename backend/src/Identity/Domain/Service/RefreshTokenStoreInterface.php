<?php

declare(strict_types=1);

namespace App\Identity\Domain\Service;

/**
 * Port for persisting and revoking active JWT refresh token identifiers.
 */
interface RefreshTokenStoreInterface
{
    public function store(
        string $jti,
        int $actorId,
        string $role,
        string $email,
        ?int $hospitalId,
        int $ttlSeconds
    ): void;

    /** @return array{actorId:int, role:string, email:string, hospitalId:?int}|null */
    public function find(string $jti): ?array;

    public function revoke(string $jti): void;
}
