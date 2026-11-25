<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\AddDoctorCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class AddDoctorController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $this->auth->ensureStarted();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
            return;
        }

        $tmpPath = '';
        $origName = '';
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = (string) $_FILES['profile_image']['tmp_name'];
            $origName = (string) $_FILES['profile_image']['name'];
        }

        $result = $this->commands->dispatch(new AddDoctorCommand(
            trim((string) ($_POST['name'] ?? '')),
            trim((string) ($_POST['job_type'] ?? '')),
            trim((string) ($_POST['email'] ?? '')),
            trim((string) ($_POST['password'] ?? '')),
            trim((string) ($_POST['credential'] ?? '')),
            trim((string) ($_POST['gender'] ?? '')),
            isset($_POST['consultation_fee']) ? (float) $_POST['consultation_fee'] : 0.0,
            trim((string) ($_POST['profile'] ?? '')),
            trim((string) ($_POST['experience'] ?? '')),
            $tmpPath,
            $origName,
            true
        ));

        echo json_encode($result);
    }
}
