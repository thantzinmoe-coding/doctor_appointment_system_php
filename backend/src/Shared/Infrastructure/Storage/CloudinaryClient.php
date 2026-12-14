<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Storage;

use CURLFile;

/**
 * Lightweight, zero-dependency Cloudinary signed upload REST client over HTTPS.
 */
final class CloudinaryClient
{
    public function __construct(
        private readonly string $cloudName,
        private readonly string $apiKey,
        private readonly string $apiSecret,
        private readonly string $baseFolder = 'das',
        private readonly int $timeoutSeconds = 20
    ) {
    }

    public static function fromEnvironment(): self
    {
        $cloudName = '';
        $apiKey = '';
        $apiSecret = '';
        $baseFolder = trim((string) (getenv('CLOUDINARY_FOLDER') ?: 'das'), '/');

        $url = getenv('CLOUDINARY_URL');
        if (is_string($url) && trim($url) !== '') {
            $parsed = parse_url(trim($url));
            if (is_array($parsed)) {
                $cloudName = (string) ($parsed['host'] ?? '');
                $apiKey = rawurldecode((string) ($parsed['user'] ?? ''));
                $apiSecret = rawurldecode((string) ($parsed['pass'] ?? ''));
            }
        }

        $envCloud = getenv('CLOUDINARY_CLOUD_NAME');
        if (is_string($envCloud) && trim($envCloud) !== '') {
            $cloudName = trim($envCloud);
        }
        $envKey = getenv('CLOUDINARY_API_KEY');
        if (is_string($envKey) && trim($envKey) !== '') {
            $apiKey = trim($envKey);
        }
        $envSecret = getenv('CLOUDINARY_API_SECRET');
        if (is_string($envSecret) && trim($envSecret) !== '') {
            $apiSecret = trim($envSecret);
        }

        return new self(
            $cloudName,
            $apiKey,
            $apiSecret,
            $baseFolder !== '' ? $baseFolder : 'das'
        );
    }

    public function isConfigured(): bool
    {
        return $this->cloudName !== '' && $this->apiKey !== '' && $this->apiSecret !== '';
    }

    public function cloudName(): string
    {
        return $this->cloudName;
    }

    public function baseFolder(): string
    {
        return $this->baseFolder;
    }

    public function folderPath(string $subFolder): string
    {
        $cleanSub = trim($subFolder, '/');
        if ($cleanSub === '') {
            return $this->baseFolder;
        }
        return $this->baseFolder . '/' . $cleanSub;
    }

    /**
     * Builds a deterministic Cloudinary HTTPS delivery URL for an already-uploaded asset.
     */
    public function deliveryUrl(string $subFolder, string $publicId, string $extension = ''): string
    {
        $folder = $this->folderPath($subFolder);
        $cleanId = trim($publicId, '/');
        $cleanExt = ltrim(strtolower(trim($extension)), '.');
        if ($cleanExt === 'jpeg') {
            $cleanExt = 'jpg';
        }
        $suffix = $cleanExt !== '' ? ('.' . $cleanExt) : '';

        return sprintf(
            'https://res.cloudinary.com/%s/image/upload/%s/%s%s',
            rawurlencode($this->cloudName),
            $folder,
            $cleanId,
            $suffix
        );
    }

    /**
     * Generates a Cloudinary SHA-1 signature from sorted upload parameters.
     *
     * @param array<string, string> $params
     */
    public function buildSignature(array $params): string
    {
        $filtered = [];
        foreach ($params as $key => $value) {
            if ($value !== '') {
                $filtered[$key] = $value;
            }
        }
        ksort($filtered);

        $parts = [];
        foreach ($filtered as $key => $value) {
            $parts[] = $key . '=' . $value;
        }

        return sha1(implode('&', $parts) . $this->apiSecret);
    }

    /**
     * Uploads a local image file to Cloudinary and returns the HTTPS secure_url on success.
     */
    public function uploadImage(
        string $localFilePath,
        string $subFolder = '',
        ?string $publicId = null,
        bool $overwrite = false,
        ?string $originalName = null
    ): ?string {
        if (!$this->isConfigured() || !is_file($localFilePath) || !function_exists('curl_init')) {
            return null;
        }

        $folder = $this->folderPath($subFolder);
        $timestamp = (string) time();
        $signParams = [
            'folder' => $folder,
            'timestamp' => $timestamp,
        ];

        if ($publicId !== null && trim($publicId) !== '') {
            $signParams['public_id'] = trim($publicId);
        }
        if ($overwrite) {
            $signParams['overwrite'] = 'true';
        }

        $signature = $this->buildSignature($signParams);
        $mimeType = function_exists('mime_content_type') ? ((string) @mime_content_type($localFilePath)) : '';
        if ($mimeType === '') {
            $mimeType = 'application/octet-stream';
        }
        $uploadFilename = ($originalName !== null && trim($originalName) !== '')
            ? basename($originalName)
            : basename($localFilePath);

        $postFields = $signParams;
        $postFields['api_key'] = $this->apiKey;
        $postFields['signature'] = $signature;
        $postFields['file'] = new CURLFile($localFilePath, $mimeType, $uploadFilename);

        $endpoint = sprintf('https://api.cloudinary.com/v1_1/%s/image/upload', rawurlencode($this->cloudName));
        $ch = curl_init($endpoint);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $responseBody = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if (!is_string($responseBody) || $httpCode < 200 || $httpCode >= 300) {
            error_log(sprintf('Cloudinary upload failed (HTTP %d): %s %s', $httpCode, $curlErr, is_string($responseBody) ? $responseBody : ''));
            return null;
        }

        $decoded = json_decode($responseBody, true);
        if (!is_array($decoded) || empty($decoded['secure_url'])) {
            error_log('Cloudinary upload returned unexpected payload: ' . $responseBody);
            return null;
        }

        return (string) $decoded['secure_url'];
    }
}
