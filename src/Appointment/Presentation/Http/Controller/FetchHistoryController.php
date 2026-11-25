<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\DTO\CompletedAppointmentItemDto;
use App\Appointment\Application\Query\ListDoctorHistoryQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class FetchHistoryController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        $doctorId = $_POST['doctor_id'] ?? null;
        if ($doctorId === null) {
            die('No doctor_id provided');
        }

        /** @var list<CompletedAppointmentItemDto> $rows */
        $rows = $this->queries->ask(new ListDoctorHistoryQuery((int) $doctorId));
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row->patientName) . '</td>';
            echo '<td>' . htmlspecialchars($row->appointmentDate) . '</td>';
            echo '<td>' . htmlspecialchars($row->startTime) . '</td>';
            echo '<td>' . htmlspecialchars($row->endTime) . '</td>';
            echo '<td>' . htmlspecialchars($row->hospitalName) . '</td>';
            echo '<td>' . htmlspecialchars($row->symptoms) . '</td>';
            echo '</tr>';
        }
    }
}
