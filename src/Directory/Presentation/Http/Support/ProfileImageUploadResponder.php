<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Support;

use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

/**
 * Shared HTTP upload extractor and JSON responder for authenticated profile photo uploads.
 */
final class ProfileImageUploadResponder
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    /**
     * Validate POST/session context, extract $_FILES['profile_image'], dispatch command, and emit JSON.
     *
     * @param callable(int, string, string, int): object $buildCommand
     */
    public function handle(?int $entityId, string $unauthorizedMessage, callable $buildCommand): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
            return;
        }

        if (!$this->auth->isLoggedIn() || $entityId === null || $entityId <= 0) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => $unauthorizedMessage]);
            return;
        }

        $file = $_FILES['profile_image'] ?? null;
        $uploadError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
        $tmpPath = is_array($file) ? (string) ($file['tmp_name'] ?? '') : '';
        $origName = is_array($file) ? (string) ($file['name'] ?? '') : '';

        /** @var array{status?:string, message?:string, imagePath?:string} $result */
        $result = $this->commands->dispatch($buildCommand($entityId, $tmpPath, $origName, $uploadError));
        if (($result['status'] ?? 'error') !== 'success') {
            http_response_code(400);
        }

        echo json_encode($result);
    }
}
