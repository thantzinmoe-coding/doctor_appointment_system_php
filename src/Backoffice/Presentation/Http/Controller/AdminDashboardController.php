<?php

declare(strict_types=1);

namespace App\Backoffice\Presentation\Http\Controller;

use App\Backoffice\Application\DTO\SystemDashboardOverviewDto;
use App\Backoffice\Application\Query\GetSystemDashboardOverviewQuery;
use App\Directory\Application\Command\DeleteDoctorCommand;
use App\Directory\Application\Command\DeleteHospitalCommand;
use App\Directory\Application\Command\SaveDoctorCommand;
use App\Directory\Application\Command\SaveHospitalCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class AdminDashboardController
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

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if ($method === 'POST' && isset($_POST['submit_hospital'])) {
            $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
            $this->commands->dispatch(new SaveHospitalCommand(
                $id,
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['location'] ?? ''),
                isset($_POST['specialty']) ? (string) $_POST['specialty'] : null,
                isset($_POST['contact']) ? (string) $_POST['contact'] : null,
                isset($_POST['rating']) && $_POST['rating'] !== '' ? (float) $_POST['rating'] : null,
                isset($_POST['emergency_services']) ? (int) $_POST['emergency_services'] : 0
            ));
            header('Location: /DAS/adminDashboard-system');
            return;
        }

        if ($method === 'POST' && isset($_POST['submit_doctor'])) {
            $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
            $this->commands->dispatch(new SaveDoctorCommand(
                $id,
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? ''),
                (string) ($_POST['job_type'] ?? ''),
                (string) ($_POST['credential'] ?? ''),
                (string) ($_POST['gender'] ?? ''),
                (float) ($_POST['consultation_fee'] ?? 0),
                (string) ($_POST['profile'] ?? ''),
                (string) ($_POST['profile_image'] ?? ''),
                (string) ($_POST['experience'] ?? '')
            ));
            header('Location: /DAS/adminDashboard-system');
            return;
        }

        if (isset($_GET['delete_hospital'])) {
            $this->commands->dispatch(new DeleteHospitalCommand((int) $_GET['delete_hospital']));
            header('Location: /DAS/adminDashboard-system');
            return;
        }

        if (isset($_GET['delete_doctor'])) {
            $this->commands->dispatch(new DeleteDoctorCommand((int) $_GET['delete_doctor']));
            header('Location: /DAS/adminDashboard-system');
            return;
        }

        /** @var SystemDashboardOverviewDto $overview */
        $overview = $this->queries->ask(new GetSystemDashboardOverviewQuery());

        $totalHospitals = $overview->totalHospitals;
        $totalDoctors = $overview->totalDoctors;
        $totalEmergencyRequests = $overview->totalEmergencyRequests;
        $hospitals = $overview->hospitals;
        $doctors = $overview->doctors;
        $emergencyRequests = $overview->emergencyRequests;

        require dirname(__DIR__) . '/View/admin_dashboard.php';
    }
}
