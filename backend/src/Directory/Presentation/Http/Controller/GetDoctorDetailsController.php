<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\DTO\AvailabilitySlotDto;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\Query\GetDoctorAvailabilityQuery;
use App\Directory\Application\Query\GetDoctorByIdQuery;
use App\Directory\Presentation\Http\Support\DirectoryJsonMapper;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;

final class GetDoctorDetailsController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $doctorId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($doctorId <= 0) {
            JsonResponse::error('Invalid doctor ID.', 400);
            return;
        }

        /** @var DoctorSummaryDto|null $doctor */
        $doctor = $this->queries->ask(new GetDoctorByIdQuery($doctorId));
        if ($doctor === null) {
            JsonResponse::error('Doctor not found.', 404);
            return;
        }

        /** @var list<AvailabilitySlotDto> $slots */
        $slots = $this->queries->ask(new GetDoctorAvailabilityQuery($doctorId));

        JsonResponse::send([
            'status' => 'success',
            'doctor' => DirectoryJsonMapper::doctor($doctor),
            'availability' => array_map([DirectoryJsonMapper::class, 'slot'], $slots),
        ]);
    }
}
