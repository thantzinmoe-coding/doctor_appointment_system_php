<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Command\CancelAppointmentCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class CancelBookingController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        if (!$this->auth->isLoggedIn()) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
            return;
        }

        if (!isset($_POST['booking_id'])) {
            echo json_encode(['status' => 'error', 'message' => 'Booking ID is required.']);
            return;
        }

        $res = $this->commands->dispatch(new CancelAppointmentCommand(
            (int) $_POST['booking_id'],
            $this->auth->email() ?? ''
        ));

        echo json_encode($res);
    }
}
