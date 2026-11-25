<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\GetAvailableTimesForDateQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class FetchAvailableTimesController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        if (!isset($_POST['hospital_id'], $_POST['doctor_id'], $_POST['date'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
            return;
        }

        $hospitalId = (int) $_POST['hospital_id'];
        $doctorId = (int) $_POST['doctor_id'];
        $date = (string) $_POST['date'];

        echo json_encode($this->queries->ask(new GetAvailableTimesForDateQuery($hospitalId, $doctorId, $date)));
    }
}
