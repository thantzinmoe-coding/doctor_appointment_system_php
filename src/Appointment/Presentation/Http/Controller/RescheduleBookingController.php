<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Command\RescheduleAppointmentCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class RescheduleBookingController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json');
        if (!$this->auth->isLoggedIn()) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized access!']);
            return;
        }

        if (!isset($_POST['booking_id'], $_POST['new_date'], $_POST['new_time'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
            return;
        }

        $res = $this->commands->dispatch(new RescheduleAppointmentCommand(
            (int) $_POST['booking_id'],
            (string) $_POST['new_date'],
            (string) $_POST['new_time']
        ));

        echo json_encode($res);
    }
}
