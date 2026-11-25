<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\GetAvailableTimesForDayQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class FetchTimesController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json');
        if (isset($_GET['hospital_id'], $_GET['date'], $_GET['doctor_id'])) {
            $hospitalId = (int) $_GET['hospital_id'];
            $doctorId = (int) $_GET['doctor_id'];
            $day = strtoupper((string) ($_GET['day'] ?? ''));

            $times = $this->queries->ask(new GetAvailableTimesForDayQuery($hospitalId, $doctorId, $day));
            echo json_encode($times);
        } else {
            echo json_encode([]);
        }
    }
}
