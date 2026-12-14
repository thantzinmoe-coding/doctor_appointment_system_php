<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\DeleteAvailabilitySlotCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class DeleteDoctorAvailabilityController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('hospital');
        if ($actor === null) {
            return;
        }

        $slotId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($slotId <= 0) {
            JsonResponse::error('Invalid availability slot ID.', 400);
            return;
        }

        $ok = (bool) $this->commands->dispatch(new DeleteAvailabilitySlotCommand($slotId));
        if (!$ok) {
            JsonResponse::error('Failed to delete availability slot.', 400);
            return;
        }

        JsonResponse::send(['status' => 'success', 'message' => 'Availability deleted successfully.']);
    }
}
