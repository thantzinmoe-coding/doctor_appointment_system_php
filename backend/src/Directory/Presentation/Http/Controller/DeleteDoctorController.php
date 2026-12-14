<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\DeleteDoctorCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class DeleteDoctorController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('hospital', 'system');
        if ($actor === null) {
            return;
        }

        $doctorId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($doctorId <= 0) {
            JsonResponse::error('Invalid doctor ID.', 400);
            return;
        }

        $ok = (bool) $this->commands->dispatch(new DeleteDoctorCommand($doctorId));
        if (!$ok) {
            JsonResponse::error('Failed to delete doctor.', 400);
            return;
        }

        JsonResponse::send(['status' => 'success', 'message' => 'Doctor deleted successfully.']);
    }
}
