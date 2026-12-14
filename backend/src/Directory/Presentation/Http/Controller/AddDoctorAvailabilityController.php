<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\AddDoctorAvailabilityCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class AddDoctorAvailabilityController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('hospital');
        if ($actor === null) {
            return;
        }

        $hospitalId = $actor['hospitalId'];
        if ($hospitalId === null || $hospitalId <= 0) {
            JsonResponse::error('Hospital ID is not set for this admin.', 403);
            return;
        }

        $doctorId = $this->request->int('doctor_id');
        $availableDays = $this->request->stringList('available_days');
        $availableTimes = $this->request->stringList('available_times');

        if ($doctorId <= 0 || $availableDays === [] || $availableTimes === []) {
            JsonResponse::error('Doctor ID, available days, and available times are required.', 400);
            return;
        }

        $this->commands->dispatch(new AddDoctorAvailabilityCommand(
            $doctorId,
            $hospitalId,
            $availableDays,
            $availableTimes
        ));

        JsonResponse::send(['status' => 'success', 'message' => 'Doctor availability added successfully.'], 201);
    }
}
