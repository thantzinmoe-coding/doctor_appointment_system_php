<?php

declare(strict_types=1);

namespace App\Directory\Infrastructure\Storage;

use App\Directory\Domain\Service\ProfileImageStorageInterface;

final class LocalProfileImageStorage implements ProfileImageStorageInterface
{
    public function __construct(
        private readonly string $uploadsDirectory
    ) {
    }

    public function storeUploadedImage(
        string $tmpFilePath,
        string $originalName,
        bool $prefixDasPath = false,
        string $category = 'doctors'
    ): ?string {
        if (!is_dir($this->uploadsDirectory)) {
            mkdir($this->uploadsDirectory, 0777, true);
        }

        $safeBase = basename($originalName);
        $fileName = $prefixDasPath ? (uniqid() . '-' . $safeBase) : (time() . '_' . $safeBase);
        $destination = rtrim($this->uploadsDirectory, '/\\') . DIRECTORY_SEPARATOR . $fileName;

        if (!@move_uploaded_file($tmpFilePath, $destination)) {
            return null;
        }

        return $prefixDasPath ? ('/DAS/uploads/' . $fileName) : $fileName;
    }
}
