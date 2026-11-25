<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\GetHospitalBookingPageDataQuery;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;

final class BookHospitalPageController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        $hospital_id = 0;
        $useremail = '';
        $hospitalData = null;
        $selected_doctor_id = [];
        $selected_doctor_name = [];
        $profileImage = '/DAS/uploads/hospital1.jpg';

        if (isset($_POST['hospital_id'], $_POST['email'])) {
            $hospital_id = (int) $_POST['hospital_id'];
            $useremail = htmlspecialchars((string) $_POST['email']);

            $data = $this->queries->ask(new GetHospitalBookingPageDataQuery($hospital_id));
            /** @var HospitalSummaryDto|null $hospitalData */
            $hospitalData = $data['hospital'];
            $selected_doctor_id = $data['doctorIds'];
            $selected_doctor_name = $data['doctorNames'];

            $rawImg = $hospitalData !== null ? trim((string) $hospitalData->profileImage) : '';
            $profileImage = MediaUrl::resolve($rawImg, '/DAS/uploads/hospital1.jpg');
        }

        require __DIR__ . '/../View/booking_hospital.php';
    }
}
