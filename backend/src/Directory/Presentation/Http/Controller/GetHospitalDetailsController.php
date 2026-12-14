<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetDoctorsInHospitalQuery;
use App\Directory\Application\Query\GetHospitalByIdQuery;
use App\Directory\Presentation\Http\Support\DirectoryJsonMapper;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;

final class GetHospitalDetailsController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $hospitalId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($hospitalId <= 0) {
            JsonResponse::error('Invalid hospital ID.', 400);
            return;
        }

        /** @var HospitalSummaryDto|null $hospital */
        $hospital = $this->queries->ask(new GetHospitalByIdQuery($hospitalId));
        if ($hospital === null) {
            JsonResponse::error('Hospital not found.', 404);
            return;
        }

        /** @var array{hospital_name:string, doctors:list<DoctorSummaryDto>} $res */
        $res = $this->queries->ask(new GetDoctorsInHospitalQuery($hospitalId));

        JsonResponse::send([
            'status' => 'success',
            'hospital' => DirectoryJsonMapper::hospital($hospital),
            'doctors' => array_map([DirectoryJsonMapper::class, 'doctor'], $res['doctors'] ?? []),
        ]);
    }
}
