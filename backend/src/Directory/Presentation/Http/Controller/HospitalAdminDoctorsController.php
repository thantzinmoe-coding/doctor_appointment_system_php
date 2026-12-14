<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\Query\GetDoctorsInHospitalQuery;
use App\Directory\Presentation\Http\Support\DirectoryJsonMapper;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class HospitalAdminDoctorsController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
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

        $hospitalId = $actor['hospitalId'] ?? $this->request->queryInt('hospital_id');
        if ($hospitalId <= 0) {
            JsonResponse::error('Hospital ID is required.', 400);
            return;
        }

        /** @var array{hospital_name:string, doctors:list<DoctorSummaryDto>} $res */
        $res = $this->queries->ask(new GetDoctorsInHospitalQuery($hospitalId));

        JsonResponse::send([
            'status' => 'success',
            'hospital_name' => (string) ($res['hospital_name'] ?? ''),
            'doctors' => array_map([DirectoryJsonMapper::class, 'doctor'], $res['doctors'] ?? []),
        ]);
    }
}
