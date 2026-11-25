<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\GetDoctorDashboardDataQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class DoctorDashboardController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $this->auth->ensureStarted();
        $doctorId = $this->auth->doctorId();

        $hospitals = [];
        $appointments = [];
        $doctorName = 'DAS Doctor';
        $doctorSpecialty = 'Specialist';
        $doctorProfileImage = '/DAS/uploads/bx-user-circle.svg';
        if ($doctorId !== null) {
            $data = $this->queries->ask(new GetDoctorDashboardDataQuery($doctorId));
            $hospitals = $data['hospitals'];
            $appointments = $data['appointments'];

            /** @var \App\Directory\Application\DTO\DoctorSummaryDto|null $doctorDto */
            $doctorDto = $this->queries->ask(new \App\Directory\Application\Query\GetDoctorByIdQuery($doctorId));
            if ($doctorDto !== null) {
                $doctorName = $doctorDto->name;
                $doctorSpecialty = $doctorDto->jobType;
                $rawImg = trim($doctorDto->profileImage);
                if ($rawImg !== '') {
                    $doctorProfileImage = MediaUrl::resolve($rawImg, '/DAS/uploads/bx-user-circle.svg');
                }
            }
        }

        require __DIR__ . '/../View/doctor_dashboard.php';
    }
}
