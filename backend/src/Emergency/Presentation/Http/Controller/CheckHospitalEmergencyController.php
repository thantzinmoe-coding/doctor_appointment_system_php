<?php

declare(strict_types=1);

namespace App\Emergency\Presentation\Http\Controller;

use App\Emergency\Application\DTO\EmergencyRequestDto;
use App\Emergency\Application\Query\ListHospitalEmergencyRequestsQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class CheckHospitalEmergencyController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('hospital');
        if ($actor === null) {
            return;
        }

        $hospitalId = $actor['hospitalId'] ?? 0;

        /** @var array{total:int, requests:list<EmergencyRequestDto>} $res */
        $res = $this->queries->ask(new ListHospitalEmergencyRequestsQuery($hospitalId));
        $requests = array_map(static fn (EmergencyRequestDto $r) => [
            'id' => $r->id,
            'hospital_id' => $r->hospitalId,
            'patient_name' => $r->patientName,
            'symptoms' => $r->symptoms,
            'division' => $r->division,
            'township' => $r->township,
            'street' => $r->street,
            'latitude' => $r->latitude,
            'longitude' => $r->longitude,
            'submitted_at' => $r->submittedAt,
        ], $res['requests']);

        JsonResponse::send([
            'status' => 'success',
            'total' => $res['total'],
            'requests' => $requests,
        ]);
    }
}
