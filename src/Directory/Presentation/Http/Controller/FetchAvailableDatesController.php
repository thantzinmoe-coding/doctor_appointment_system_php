<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\GetUpcomingAvailableDatesQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class FetchAvailableDatesController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json');
        if (!isset($_POST['hospital_id'], $_POST['doctor_id'])) {
            echo json_encode(['error' => 'Invalid request']);
            return;
        }

        $hospitalId = (int) $_POST['hospital_id'];
        $doctorId = (int) $_POST['doctor_id'];
        echo json_encode($this->queries->ask(new GetUpcomingAvailableDatesQuery($hospitalId, $doctorId)));
    }
}
