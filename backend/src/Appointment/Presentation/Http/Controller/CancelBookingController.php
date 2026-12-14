<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Command\CancelAppointmentCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class CancelBookingController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        $bookingId = isset($params['id']) && is_numeric($params['id'])
            ? (int) $params['id']
            : $this->request->int('booking_id');

        if ($bookingId <= 0) {
            JsonResponse::error('Booking ID is required.', 400);
            return;
        }

        /** @var array{status:string, message:string} $res */
        $res = $this->commands->dispatch(new CancelAppointmentCommand(
            $bookingId,
            $actor['email']
        ));

        $code = ($res['status'] ?? 'error') === 'success' ? 200 : 400;
        JsonResponse::send($res, $code);
    }
}
