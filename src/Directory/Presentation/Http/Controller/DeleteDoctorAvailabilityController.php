<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\DeleteAvailabilitySlotCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class DeleteDoctorAvailabilityController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $this->auth->ensureStarted();
        if (isset($_GET['id'])) {
            $ok = $this->commands->dispatch(new DeleteAvailabilitySlotCommand((int) $_GET['id']));
            if ($ok) {
                header('Location: /DAS/adminDashboard-hospital?message=Availability deleted successfully');
            } else {
                header('Location: /DAS/adminDashboard-hospital?error=Failed to delete availability');
            }
        } else {
            header('Location: /DAS/adminDashboard-hospital?error=No ID provided');
        }
    }
}
