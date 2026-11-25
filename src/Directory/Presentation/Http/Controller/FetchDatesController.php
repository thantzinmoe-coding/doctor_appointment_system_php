<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\GetAvailableDaysForDoctorHospitalQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class FetchDatesController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json');
        $hospitalId = (int) ($_GET['hospital_id'] ?? 0);
        $doctorId = (int) ($_GET['doctor_id'] ?? 0);

        $dates = $this->queries->ask(new GetAvailableDaysForDoctorHospitalQuery($doctorId, $hospitalId));
        echo json_encode(array_values($dates));
    }
}
