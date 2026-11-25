<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Command\CompleteAppointmentCommand;
use App\Shared\Application\Bus\CommandBusInterface;

final class CompleteAppointmentController
{
    public function __construct(
        private readonly CommandBusInterface $commands
    ) {
    }

    public function __invoke(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
            return;
        }

        $data = json_decode((string) file_get_contents('php://input'), true);
        $id = isset($data['id']) ? (int) $data['id'] : 0;

        $res = $this->commands->dispatch(new CompleteAppointmentCommand($id));
        echo json_encode($res);
    }
}
