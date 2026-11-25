<?php

declare(strict_types=1);

namespace App\Directory\Application\Service;

use App\Directory\Domain\Service\ProfileImageStorageInterface;
use App\Shared\Application\Support\MediaUrl;

/**
 * Validates, stores, and persists uploaded profile photos for Directory entities.
 */
final class ProfileImageUploadService
{
    /** @var list<string> */
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const MAX_FILE_BYTES = 5242880; // 5 MB

    public function __construct(
        private readonly ProfileImageStorageInterface $storage
    ) {
    }

    /**
     * Validate and store an uploaded image, then persist its filename via callback.
     *
     * @param callable(int, string): bool $persistFilename
     * @return array{status:string, message:string, imagePath?:string}
     */
    public function upload(
        int $entityId,
        string $tmpFilePath,
        string $originalFileName,
        int $uploadError,
        callable $persistFilename,
        string $category = 'doctors'
    ): array {
        if ($entityId <= 0) {
            return ['status' => 'error', 'message' => 'Account context not found.'];
        }

        if ($uploadError !== UPLOAD_ERR_OK || $tmpFilePath === '' || $originalFileName === '') {
            return ['status' => 'error', 'message' => 'Please select a valid image file.'];
        }

        $ext = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return ['status' => 'error', 'message' => 'Only JPG, JPEG, PNG, GIF, and WEBP images are allowed.'];
        }

        if (is_file($tmpFilePath) && @filesize($tmpFilePath) > self::MAX_FILE_BYTES) {
            return ['status' => 'error', 'message' => 'Image file must be 5 MB or smaller.'];
        }

        $storedFilename = $this->storage->storeUploadedImage($tmpFilePath, $originalFileName, false, $category);
        if ($storedFilename === null || $storedFilename === '') {
            return ['status' => 'error', 'message' => 'Failed to store uploaded image.'];
        }

        if (!$persistFilename($entityId, $storedFilename)) {
            return ['status' => 'error', 'message' => 'Failed to save profile image.'];
        }

        $imagePath = MediaUrl::resolve($storedFilename);

        return [
            'status' => 'success',
            'message' => 'Profile image updated successfully!',
            'imagePath' => $imagePath,
        ];
    }
}
