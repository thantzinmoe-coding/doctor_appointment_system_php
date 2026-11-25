<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Command\BookAppointmentCommand;
use App\Shared\Application\Bus\CommandBusInterface;

final class BookAppointmentController
{
    public function __construct(
        private readonly CommandBusInterface $commands
    ) {
    }

    public function __invoke(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $res = $this->commands->dispatch(new BookAppointmentCommand(
            (int) ($_POST['doctor_id'] ?? 0),
            (int) ($_POST['hospital_id'] ?? 0),
            htmlspecialchars((string) ($_POST['useremail'] ?? '')),
            (string) ($_POST['date'] ?? ''),
            (string) ($_POST['time'] ?? ''),
            htmlspecialchars((string) ($_POST['patient_name'] ?? '')),
            htmlspecialchars((string) ($_POST['symptoms'] ?? '')),
            (int) ($_POST['token_number'] ?? 0)
        ));

        echo json_encode($res);
    }
}
