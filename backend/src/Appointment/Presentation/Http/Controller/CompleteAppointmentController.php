<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Command\CompleteAppointmentCommand;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class CompleteAppointmentController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('doctor');
        if ($actor === null) {
            return;
        }

        $id = isset($params['id']) && is_numeric($params['id'])
            ? (int) $params['id']
            : $this->request->int('id');

        if ($id <= 0) {
            JsonResponse::error('Appointment ID is required.', 400);
            return;
        }

        $booking = $this->appointments->findById($id);
        if ($booking === null) {
            JsonResponse::error('Appointment not found.', 404);
            return;
        }

        if ($booking->doctorId() !== $actor['actorId']) {
            JsonResponse::error('Forbidden: you cannot complete another doctor’s appointment.', 403);
            return;
        }

        /** @var array{status:string, message:string} $res */
        $res = $this->commands->dispatch(new CompleteAppointmentCommand($id));
        $code = ($res['status'] ?? 'error') === 'success' ? 200 : 400;
        JsonResponse::send($res, $code);
    }
}
