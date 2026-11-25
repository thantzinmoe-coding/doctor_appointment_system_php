<?php

declare(strict_types=1);

namespace App\Emergency\Presentation\Http\Controller;

use App\Emergency\Application\DTO\EmergencyRequestDto;
use App\Emergency\Application\Query\ListHospitalEmergencyRequestsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class CheckHospitalEmergencyController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        $hospitalId = isset($_GET['hospital_id']) ? (int) $_GET['hospital_id'] : 0;

        /** @var array{total:int, requests:list<EmergencyRequestDto>} $res */
        $res = $this->queries->ask(new ListHospitalEmergencyRequestsQuery($hospitalId));
        $requests = array_map(static fn (EmergencyRequestDto $r) => [
            'id' => $r->id,
            'patient_name' => htmlspecialchars($r->patientName),
            'symptoms' => htmlspecialchars($r->symptoms),
            'division' => htmlspecialchars($r->division),
            'township' => htmlspecialchars($r->township),
            'street' => htmlspecialchars($r->street),
            'latitude' => $r->latitude,
            'longitude' => $r->longitude,
            'submitted_at' => $r->submittedAt,
        ], $res['requests']);

        header('Content-Type: application/json');
        echo json_encode(['total' => $res['total'], 'requests' => $requests]);
    }
}
