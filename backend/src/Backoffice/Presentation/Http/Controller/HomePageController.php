<?php

declare(strict_types=1);

namespace App\Backoffice\Presentation\Http\Controller;

use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\ListAllDoctorsBasicQuery;
use App\Directory\Application\Query\ListAllHospitalsQuery;
use App\Directory\Application\Query\ListDoctorsPaginatedQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;

final class HomePageController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        /** @var list<HospitalSummaryDto> $allHospitals */
        $allHospitals = $this->queries->ask(new ListAllHospitalsQuery());
        $featuredHospitals = array_map(
            static fn (HospitalSummaryDto $h) => [
                'hospital_id' => $h->hospitalId,
                'name' => $h->name,
                'location' => $h->location,
                'specialty' => $h->specialty,
                'contact' => $h->contact,
                'rating' => $h->rating,
                'emergency_services' => $h->emergencyServices,
                'profile_image' => MediaUrl::resolve($h->profileImage, '/uploads/hospital1.jpg'),
            ],
            array_slice($allHospitals, 0, 3)
        );

        /** @var list<DoctorSummaryDto> $featuredDoctorDtos */
        $featuredDoctorDtos = $this->queries->ask(new ListDoctorsPaginatedQuery(3, 0));
        $featuredDoctors = array_map(
            static fn (DoctorSummaryDto $d) => [
                'doctor_id' => $d->doctorId,
                'name' => $d->name,
                'job_type' => $d->jobType,
                'credential' => $d->credential,
                'gender' => $d->gender,
                'consultation_fee' => $d->consultationFee,
                'experience' => $d->experience,
                'profile_image' => MediaUrl::resolve($d->profileImage),
            ],
            $featuredDoctorDtos
        );

        /** @var list<DoctorSummaryDto> $allDoctors */
        $allDoctors = $this->queries->ask(new ListAllDoctorsBasicQuery());

        JsonResponse::send([
            'status' => 'success',
            'totalHospitals' => count($allHospitals),
            'totalDoctors' => count($allDoctors),
            'featuredHospitals' => $featuredHospitals,
            'featuredDoctors' => $featuredDoctors,
        ]);
    }
}
