<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\DeleteDoctorCommand;
use App\Directory\Application\Command\UpdateDoctorBasicCommand;
use App\Directory\Application\Query\GetDoctorsInHospitalQuery;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;

final class HospitalAdminDoctorsController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        if (isset($_GET['delete_id'])) {
            $this->commands->dispatch(new DeleteDoctorCommand((int) $_GET['delete_id']));
            header('Location: /DAS/hospital-admin');
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['edit_doctor_id'])) {
            $this->commands->dispatch(new UpdateDoctorBasicCommand(
                (int) $_POST['edit_doctor_id'],
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['job_type'] ?? ''),
                (string) ($_POST['gender'] ?? ''),
                (string) ($_POST['experience'] ?? ''),
                (float) ($_POST['consultation_fee'] ?? 0)
            ));
        }

        $hospital_name = '';
        $doctors = [];
        $requestedHospitalId = $_POST['hospital_id'] ?? $_GET['hospital_id'] ?? null;
        if ($requestedHospitalId !== null && $requestedHospitalId !== '') {
            $res = $this->queries->ask(new GetDoctorsInHospitalQuery((int) $requestedHospitalId));
            $hospital_name = (string) ($res['hospital_name'] ?? '');
            $doctors = $res['doctors'] ?? [];
        }

        if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
            header('Content-Type: application/json; charset=utf-8');
            $payload = array_map(static fn ($d) => [
                'doctor_id' => $d->doctorId,
                'name' => $d->name,
                'job_type' => $d->jobType,
                'gender' => $d->gender,
                'experience' => $d->experience,
                'consultation_fee' => $d->consultationFee,
            ], $doctors);
            echo json_encode([
                'hospital_name' => $hospital_name,
                'doctors' => $payload,
            ]);
            return;
        }

        require __DIR__ . '/../View/hospital_admin.php';
    }
}
