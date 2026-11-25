<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Storage;

use App\Identity\Domain\Service\UserAvatarStorageInterface;
use App\Shared\Infrastructure\Storage\CloudinaryClient;

/**
 * Stores uploaded patient/user avatars in Cloudinary under <baseFolder>/users (default: das/users).
 */
final class CloudinaryUserAvatarStorage implements UserAvatarStorageInterface
{
    public function __construct(
        private readonly CloudinaryClient $cloudinary,
        private readonly string $subFolder = 'users'
    ) {
    }

    public function storeAvatar(string $tmpFilePath, string $originalName): ?string
    {
        return $this->cloudinary->uploadImage(
            $tmpFilePath,
            $this->subFolder,
            null,
            false,
            $originalName
        );
    }
}
