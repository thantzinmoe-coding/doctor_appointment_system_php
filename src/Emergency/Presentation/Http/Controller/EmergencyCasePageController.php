<?php

declare(strict_types=1);

namespace App\Emergency\Presentation\Http\Controller;

use App\Directory\Application\Query\GetEmergencyHospitalsQuery;
use App\Emergency\Application\Command\SubmitEmergencyRequestCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;

final class EmergencyCasePageController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        $hospitals = $this->queries->ask(new GetEmergencyHospitalsQuery());
        $submissionScript = '';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $hospitalId = isset($_POST['hospital_id']) && $_POST['hospital_id'] !== '' ? (int) $_POST['hospital_id'] : null;
            $lat = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
            $lon = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;

            $result = $this->commands->dispatch(new SubmitEmergencyRequestCommand(
                (string) ($_POST['patient_name'] ?? ''),
                (string) ($_POST['symptoms'] ?? ''),
                $hospitalId,
                (string) ($_POST['division'] ?? ''),
                (string) ($_POST['township'] ?? ''),
                (string) ($_POST['street'] ?? ''),
                $lat,
                $lon
            ));

            if ($result['status'] === 'missing_hospital' || $result['status'] === 'invalid_hospital') {
                $msg = addslashes($result['message']);
                echo "<script>alert('{$msg}'); history.back();</script>";
                return;
            }

            if ($result['status'] === 'success') {
                $submissionScript = "<script>alert('Emergency request submitted successfully!'); scheduleFollowUp();</script>";
            } else {
                $msg = addslashes($result['message']);
                $submissionScript = "<script>alert('Error: {$msg}');</script>";
            }
        }

        require __DIR__ . '/../View/emergency_case.php';
    }
}
