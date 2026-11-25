<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\DeleteHospitalCommand;
use App\Directory\Application\Command\SaveHospitalCommand;
use App\Directory\Application\Query\GetAllHospitalsCountQuery;
use App\Directory\Application\Query\ListAllHospitalsQuery;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class AddHospitalController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $this->auth->ensureStarted();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['submit_hospital'])) {
            $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
            $tmpPath = isset($_FILES['profile_image']['tmp_name']) ? (string) $_FILES['profile_image']['tmp_name'] : null;
            $origName = isset($_FILES['profile_image']['name']) ? (string) $_FILES['profile_image']['name'] : null;

            $this->commands->dispatch(new SaveHospitalCommand(
                $id,
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['location'] ?? ''),
                isset($_POST['specialty']) ? (string) $_POST['specialty'] : '',
                isset($_POST['contact']) ? (string) $_POST['contact'] : '',
                isset($_POST['rating']) && $_POST['rating'] !== '' ? (float) $_POST['rating'] : null,
                isset($_POST['emergency_services']) ? (int) $_POST['emergency_services'] : 0,
                $tmpPath,
                $origName
            ));

            header('Location: /DAS/adminDashboard-system');
            exit();
        }

        if (isset($_GET['delete'])) {
            $this->commands->dispatch(new DeleteHospitalCommand((int) $_GET['delete']));
            header('Location: /DAS/adminDashboard-system');
            exit();
        }

        $hospitals = $this->queries->ask(new ListAllHospitalsQuery());
        $totalHospitals = $this->queries->ask(new GetAllHospitalsCountQuery());
        $message = null;

        require __DIR__ . '/../View/add_hospital.php';
    }
}
