<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Command\BookAppointmentCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class BookAppointmentController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        /** @var array{message?:string, error?:string} $res */
        $res = $this->commands->dispatch(new BookAppointmentCommand(
            $this->request->int('doctor_id'),
            $this->request->int('hospital_id'),
            $actor['email'],
            $this->request->trimmed('date'),
            $this->request->trimmed('time'),
            $this->request->trimmed('patient_name'),
            $this->request->trimmed('symptoms'),
            $this->request->int('token_number')
        ));

        if (!empty($res['error'])) {
            JsonResponse::send([
                'status' => 'error',
                'error' => $res['error'],
                'message' => $res['error'],
            ], 400);
            return;
        }

        JsonResponse::send([
            'status' => 'success',
            'message' => $res['message'] ?? 'Appointment booked successfully.',
        ], 201);
    }
}
