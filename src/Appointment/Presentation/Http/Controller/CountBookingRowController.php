<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\CountAppointmentsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class CountBookingRowController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            echo json_encode(['error' => 'An error occurred!']);
            return;
        }

        $doctorId = $_GET['doctor_id'] ?? null;
        $hospitalId = $_GET['hospital_id'] ?? null;

        if (!$doctorId || !$hospitalId) {
            echo json_encode(['error' => 'Missing doctor_id or hospital_id']);
            return;
        }

        $total = $this->queries->ask(new CountAppointmentsQuery((int) $doctorId, (int) $hospitalId));
        echo json_encode(['total' => $total]);
    }
}
