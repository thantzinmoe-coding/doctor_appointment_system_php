<?php

declare(strict_types=1);

namespace App\Directory\Domain\Service;

interface ProfileImageStorageInterface
{
    public function storeUploadedImage(
        string $tmpFilePath,
        string $originalName,
        bool $prefixDasPath = false,
        string $category = 'doctors'
    ): ?string;
}
