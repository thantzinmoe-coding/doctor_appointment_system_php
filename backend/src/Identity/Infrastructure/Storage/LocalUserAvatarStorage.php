<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Storage;

use App\Identity\Domain\Service\UserAvatarStorageInterface;

final class LocalUserAvatarStorage implements UserAvatarStorageInterface
{
    public function __construct(
        private readonly string $uploadsDirectory
    ) {
    }

    public function storeAvatar(string $tmpFilePath, string $originalName): ?string
    {
        if (!is_dir($this->uploadsDirectory)) {
            mkdir($this->uploadsDirectory, 0777, true);
        }

        $filename = time() . '_' . basename($originalName);
        $destination = rtrim($this->uploadsDirectory, '/\\') . DIRECTORY_SEPARATOR . $filename;

        if (!@move_uploaded_file($tmpFilePath, $destination)) {
            return null;
        }

        return $filename;
    }
}
