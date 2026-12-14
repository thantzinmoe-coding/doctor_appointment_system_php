<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\SaveDoctorCommand;
use App\Directory\Application\Command\UpdateDoctorBasicCommand;
use App\Directory\Application\Command\UpdateDoctorWithAvailabilityCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class UpdateDoctorController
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
        $actor = $this->auth->requireRole('hospital', 'system');
        if ($actor === null) {
            return;
        }

        $doctorId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($doctorId <= 0) {
            JsonResponse::error('Invalid doctor ID.', 400);
            return;
        }

        $name = $this->request->trimmed('name');
        $jobType = $this->request->trimmed('job_type');
        if ($name === '' || $jobType === '') {
            JsonResponse::error('Name and specialty are required.', 400);
            return;
        }

        $availableDays = $this->request->stringList('available_days');
        $availableTimes = $this->request->stringList('available_times');

        if ($actor['role'] === 'hospital' && ($availableDays !== [] || $availableTimes !== [])) {
            $hospitalId = $actor['hospitalId'] ?? 0;
            $this->commands->dispatch(new UpdateDoctorWithAvailabilityCommand(
                $doctorId,
                $hospitalId,
                $name,
                $jobType,
                $availableDays,
                $availableTimes
            ));
            JsonResponse::send(['status' => 'success', 'message' => 'Doctor schedule updated successfully.']);
            return;
        }

        if ($actor['role'] === 'system' && $this->request->has('email')) {
            $ok = $this->commands->dispatch(new SaveDoctorCommand(
                $doctorId,
                $name,
                $this->request->trimmed('email'),
                $this->request->string('password'),
                $jobType,
                $this->request->trimmed('credential'),
                $this->request->trimmed('gender'),
                $this->request->float('consultation_fee'),
                $this->request->trimmed('profile'),
                $this->request->trimmed('profile_image'),
                $this->request->trimmed('experience')
            ));
            if (!$ok) {
                JsonResponse::error('Failed to update doctor.', 400);
                return;
            }
            JsonResponse::send(['status' => 'success', 'message' => 'Doctor updated successfully.']);
            return;
        }

        $this->commands->dispatch(new UpdateDoctorBasicCommand(
            $doctorId,
            $name,
            $jobType,
            $this->request->trimmed('gender'),
            $this->request->trimmed('experience'),
            $this->request->float('consultation_fee')
        ));

        JsonResponse::send(['status' => 'success', 'message' => 'Doctor updated successfully.']);
    }
}
