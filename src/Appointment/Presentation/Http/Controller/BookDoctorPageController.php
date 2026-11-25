<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\GetDoctorBookingPageDataQuery;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;

final class BookDoctorPageController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        if (!isset($_POST['doctor_id'], $_POST['email'])) {
            header('Location: /DAS/Home');
            exit;
        }

        $doctor_id = (int) $_POST['doctor_id'];
        $useremail = htmlspecialchars((string) $_POST['email']);

        $data = $this->queries->ask(new GetDoctorBookingPageDataQuery($doctor_id));
        /** @var DoctorSummaryDto|null $doctorData */
        $doctorData = $data['doctor'];
        $selected_hospital_id = $data['hospitalIds'];
        $selected_hospital_name = $data['hospitalNames'];

        $rawImg = $doctorData !== null ? trim((string) $doctorData->profileImage) : '';
        $profileImage = MediaUrl::resolve($rawImg, '/DAS/uploads/bx-user-circle.svg');

        require __DIR__ . '/../View/booking_doctor.php';
    }
}
