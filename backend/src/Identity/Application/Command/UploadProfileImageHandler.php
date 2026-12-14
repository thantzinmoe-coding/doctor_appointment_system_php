<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\UserAvatarStorageInterface;
use App\Shared\Application\Support\MediaUrl;

final class UploadProfileImageHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly UserAvatarStorageInterface $storage
    ) {
    }

    /** @return array{status:string, imagePath?:string, message?:string} */
    public function __invoke(UploadProfileImageCommand $command): array
    {
        $filename = $this->storage->storeAvatar($command->tmpFilePath, $command->originalFileName);
        if ($filename === null) {
            return ['status' => 'error', 'message' => 'File upload failed.'];
        }

        if ($this->users->updateProfileImage($command->userId, $filename)) {
            return ['status' => 'success', 'imagePath' => MediaUrl::resolve($filename)];
        }

        return ['status' => 'error', 'message' => 'Database update failed.'];
    }
}
