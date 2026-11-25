<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\UpdateDoctorWithAvailabilityCommand;
use App\Directory\Application\Query\GetDoctorEditDetailsQuery;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class EditDoctorController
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

        if (!isset($_GET['doctor_id']) || empty($_GET['doctor_id'])) {
            die('Invalid doctor ID.');
        }
        $doctorId = (int) $_GET['doctor_id'];
        $doctor = $this->queries->ask(new GetDoctorEditDetailsQuery($doctorId));
        if ($doctor === null) {
            die('Doctor not found.');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $jobType = trim((string) ($_POST['job_type'] ?? ''));
            $availableDays = isset($_POST['available_days']) && is_array($_POST['available_days'])
                ? array_values(array_map('strval', $_POST['available_days']))
                : [];
            $availableTimes = isset($_POST['available_times']) && is_array($_POST['available_times'])
                ? array_values(array_map('strval', $_POST['available_times']))
                : [];

            if ($name !== '' && $jobType !== '') {
                $hospitalId = $this->auth->hospitalId() ?? 0;
                $this->commands->dispatch(new UpdateDoctorWithAvailabilityCommand(
                    $doctorId,
                    $hospitalId,
                    $name,
                    $jobType,
                    $availableDays,
                    $availableTimes
                ));
                echo "<script>alert('Doctor updated successfully!'); window.location.href='/DAS/adminDashboard-hospital';</script>";
                exit();
            }

            echo "<script>alert('All fields are required!');</script>";
        }

        require __DIR__ . '/../View/edit_doctor.php';
    }
}
