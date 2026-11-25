<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Application\Query\ListHospitalDoctorAppointmentsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class FetchAppointmentsController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        $hospitalId = $_POST['hospital_id'] ?? null;
        $doctorId = $_POST['doctor_id'] ?? null;

        if ($hospitalId === null) {
            die('Error: hospital_id is required');
        }
        if ($doctorId === null) {
            die('Error: doctor_id is required');
        }

        /** @var list<AppointmentItemDto> $appointments */
        $appointments = $this->queries->ask(new ListHospitalDoctorAppointmentsQuery((int) $hospitalId, (int) $doctorId));
        if ($appointments === []) {
            echo "<tr><td colspan='3'>No appointments found</td></tr>";
            return;
        }

        foreach ($appointments as $appointment) {
            echo "<tr data-id='" . (int) $appointment->id . "'>";
            echo "<td class='text-start fw-semibold'>" . htmlspecialchars($appointment->patientName) . '</td>';
            echo "<td class='text-start'><span class='das-badge das-badge-slate'>" . htmlspecialchars($appointment->startTime) . ' - ' . htmlspecialchars($appointment->endTime) . '</span></td>';
            echo "<td class='text-start'><div class='appointment-actions'><button class='das-btn das-btn-primary das-btn-sm done-btn'><i class='fa-solid fa-check'></i> Done</button></div></td>";
            echo '</tr>';
        }
    }
}
