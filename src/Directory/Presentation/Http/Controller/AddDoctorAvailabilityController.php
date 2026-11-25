<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\AddDoctorAvailabilityCommand;
use App\Directory\Application\Query\ListAllDoctorsBasicQuery;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class AddDoctorAvailabilityController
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
        $doctors = $this->queries->ask(new ListAllDoctorsBasicQuery());

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $doctorId = (int) ($_POST['doctor_id'] ?? 0);
            $availableDays = isset($_POST['available_days']) && is_array($_POST['available_days'])
                ? array_values(array_map('strval', $_POST['available_days']))
                : [];
            $availableTimes = isset($_POST['available_times']) && is_array($_POST['available_times'])
                ? array_values(array_map('strval', $_POST['available_times']))
                : [];

            if ($doctorId > 0 && $availableDays !== [] && $availableTimes !== []) {
                $hospitalId = $this->auth->hospitalId();
                if ($hospitalId === null) {
                    die('Hospital ID is not set.');
                }

                $this->commands->dispatch(new AddDoctorAvailabilityCommand(
                    $doctorId,
                    $hospitalId,
                    $availableDays,
                    $availableTimes
                ));

                echo "<script>alert('Doctor availability added successfully!'); window.location.href='/DAS/adminDashboard-hospital';</script>";
                exit();
            }

            echo "<script>alert('Please select a doctor and provide availability details.');</script>";
        }

        require __DIR__ . '/../View/add_doctor_availability.php';
    }
}
