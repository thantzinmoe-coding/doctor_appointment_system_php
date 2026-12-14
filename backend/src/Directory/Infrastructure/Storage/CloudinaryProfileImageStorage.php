<?php

declare(strict_types=1);

namespace App\Directory\Infrastructure\Storage;

use App\Directory\Domain\Service\ProfileImageStorageInterface;
use App\Shared\Infrastructure\Storage\CloudinaryClient;

/**
 * Stores uploaded doctor and hospital profile images in Cloudinary under
 * <baseFolder>/doctors or <baseFolder>/hospitals (default: das/doctors, das/hospitals).
 */
final class CloudinaryProfileImageStorage implements ProfileImageStorageInterface
{
    public function __construct(
        private readonly CloudinaryClient $cloudinary
    ) {
    }

    public function storeUploadedImage(
        string $tmpFilePath,
        string $originalName,
        bool $prefixDasPath = false,
        string $category = 'doctors'
    ): ?string {
        $subFolder = $category === 'hospitals' ? 'hospitals' : 'doctors';

        return $this->cloudinary->uploadImage(
            $tmpFilePath,
            $subFolder,
            null,
            false,
            $originalName
        );
    }
}
