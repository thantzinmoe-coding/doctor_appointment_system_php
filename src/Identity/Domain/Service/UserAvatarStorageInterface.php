<?php

declare(strict_types=1);

namespace App\Identity\Domain\Service;

interface UserAvatarStorageInterface
{
    public function storeAvatar(string $tmpFilePath, string $originalName): ?string;
}
