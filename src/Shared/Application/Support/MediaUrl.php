<?php

declare(strict_types=1);

namespace App\Shared\Application\Support;

/**
 * Resolves profile/entity image values whether stored as full HTTP(S) CDN URLs,
 * root-relative paths, or legacy local filenames under /DAS/uploads/.
 */
final class MediaUrl
{
    public static function resolve(?string $rawPath, string $fallback = '/DAS/uploads/bx-user-circle.svg'): string
    {
        $trimmed = trim((string) $rawPath);
        if ($trimmed === '') {
            return $fallback;
        }

        if (
            str_starts_with($trimmed, 'https://')
            || str_starts_with($trimmed, 'http://')
            || str_starts_with($trimmed, '/')
        ) {
            return $trimmed;
        }

        return '/DAS/uploads/' . $trimmed;
    }

    /**
     * Appends a cache-busting timestamp query string only for local paths;
     * remote CDN URLs (e.g., Cloudinary versioned URLs) are returned as-is.
     */
    public static function withCacheBuster(string $url): string
    {
        if (str_starts_with($url, 'https://') || str_starts_with($url, 'http://')) {
            return $url;
        }

        $sep = str_contains($url, '?') ? '&' : '?';
        return $url . $sep . 't=' . time();
    }
}
