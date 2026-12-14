<?php

declare(strict_types=1);

namespace App\Emergency\Application\Command;

use App\Directory\Application\Query\IsEmergencyHospitalQuery;
use App\Emergency\Domain\Entity\EmergencyRequest;
use App\Emergency\Domain\Repository\EmergencyRequestRepositoryInterface;
use App\Shared\Application\Bus\QueryBusInterface;

final class SubmitEmergencyRequestHandler
{
    public function __construct(
        private readonly EmergencyRequestRepositoryInterface $repository,
        private readonly QueryBusInterface $queries
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(SubmitEmergencyRequestCommand $command): array
    {
        if ($command->hospitalId === null || $command->hospitalId <= 0) {
            return ['status' => 'missing_hospital', 'message' => 'Please select a hospital for emergency service.'];
        }

        $isAvailable = (bool) $this->queries->ask(new IsEmergencyHospitalQuery($command->hospitalId));
        if (!$isAvailable) {
            return ['status' => 'invalid_hospital', 'message' => 'Invalid or unavailable hospital selected. Please choose a valid hospital with emergency services.'];
        }

        $saved = $this->repository->save(new EmergencyRequest(
            null,
            $command->patientName,
            $command->symptoms,
            $command->hospitalId,
            $command->division,
            $command->township,
            $command->street,
            $command->latitude,
            $command->longitude
        ));

        return $saved
            ? ['status' => 'success', 'message' => 'Emergency request submitted successfully!']
            : ['status' => 'error', 'message' => 'Failed to save emergency request.'];
    }
}
