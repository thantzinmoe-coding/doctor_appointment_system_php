<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\ListDoctorAppointmentsForHospitalAdminQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class HospitalAdminViewAppointmentsController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        if (!$this->auth->isLoggedIn()) {
            header('Location: /DAS/login');
            exit();
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || !isset($_GET['doctor_id'])) {
            echo '<div class="container text-center mt-5">
                <h2>No Doctor Selected</h2>
                <p>Please select a doctor first.</p>
                <a href="/DAS/adminDashboard-hospital" class="btn btn-primary">Go Back</a>
            </div>';
            return;
        }

        $appointments = $this->queries->ask(new ListDoctorAppointmentsForHospitalAdminQuery((int) $_GET['doctor_id']));
        require __DIR__ . '/../View/hos_admin_view_appointment.php';
    }
}
