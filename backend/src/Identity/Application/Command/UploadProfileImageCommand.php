<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final class UploadProfileImageCommand
{
    public function __construct(
        public readonly int $userId,
        public readonly string $tmpFilePath,
        public readonly string $originalFileName
    ) {
    }
}
