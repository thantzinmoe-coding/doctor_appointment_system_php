<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\DeleteHospitalCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class DeleteHospitalController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('system');
        if ($actor === null) {
            return;
        }

        $hospitalId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($hospitalId <= 0) {
            JsonResponse::error('Invalid hospital ID.', 400);
            return;
        }

        $ok = (bool) $this->commands->dispatch(new DeleteHospitalCommand($hospitalId));
        if (!$ok) {
            JsonResponse::error('Failed to delete hospital.', 400);
            return;
        }

        JsonResponse::send(['status' => 'success', 'message' => 'Hospital deleted successfully.']);
    }
}
