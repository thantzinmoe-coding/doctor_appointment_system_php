<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\DeleteHospitalCommand;
use App\Directory\Application\Command\SaveHospitalCommand;
use App\Directory\Application\Query\ListAllHospitalsQuery;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;

final class SystemAdminHospitalsController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        $message = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
            $ok = $this->commands->dispatch(new SaveHospitalCommand(
                $id,
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['location'] ?? ''),
                (string) ($_POST['specialty'] ?? ''),
                (string) ($_POST['contact'] ?? ''),
                null,
                isset($_POST['emergency_services']) ? 1 : 0,
                null,
                null
            ));
            $message = $ok ? '<span style="color: green; font-size: 20px;">✅</span>' : 'Error';

            if (isset($_GET['delete'])) {
                $delOk = $this->commands->dispatch(new DeleteHospitalCommand((int) $_GET['delete']));
                $message = $delOk ? '<span style="color: green; font-size: 20px;">✅</span>' : 'Error';
            }
        }

        $hospitals = $this->queries->ask(new ListAllHospitalsQuery());
        require __DIR__ . '/../View/system_admin_hospitals.php';
    }
}
