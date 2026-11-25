<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\DeleteDoctorCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class DeleteDoctorController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $this->auth->ensureStarted();
        if (!isset($_GET['doctor_id']) || empty($_GET['doctor_id'])) {
            die('Invalid doctor ID.');
        }

        $this->commands->dispatch(new DeleteDoctorCommand((int) $_GET['doctor_id']));
        echo "<script>alert('Doctor deleted successfully!'); window.location.href='/DAS/adminDashboard-hospital';</script>";
    }
}
