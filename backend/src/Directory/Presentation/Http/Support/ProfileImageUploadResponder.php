<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Support;

use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

/**
 * Shared HTTP upload extractor and JSON responder for authenticated profile photo uploads.
 */
final class ProfileImageUploadResponder
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth
    ) {
    }

    /**
     * Validate JWT role/entity context, extract $_FILES['profile_image'], dispatch command, and emit JSON.
     *
     * @param callable(int, string, string, int): object $buildCommand
     */
    public function handle(string $requiredRole, ?int $entityId, string $unauthorizedMessage, callable $buildCommand): void
    {
        $actor = $this->auth->requireRole($requiredRole);
        if ($actor === null) {
            return;
        }

        if ($entityId === null || $entityId <= 0) {
            JsonResponse::error($unauthorizedMessage, 403);
            return;
        }

        $file = $_FILES['profile_image'] ?? null;
        $uploadError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
        $tmpPath = is_array($file) ? (string) ($file['tmp_name'] ?? '') : '';
        $origName = is_array($file) ? (string) ($file['name'] ?? '') : '';

        /** @var array{status?:string, message?:string, imagePath?:string} $result */
        $result = $this->commands->dispatch($buildCommand($entityId, $tmpPath, $origName, $uploadError));
        $statusCode = ($result['status'] ?? 'error') === 'success' ? 200 : 400;

        JsonResponse::send($result, $statusCode);
    }
}
