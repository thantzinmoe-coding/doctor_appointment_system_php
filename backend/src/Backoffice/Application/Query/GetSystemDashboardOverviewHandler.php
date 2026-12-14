<?php

declare(strict_types=1);

namespace App\Backoffice\Application\Query;

use App\Backoffice\Application\DTO\SystemDashboardOverviewDto;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetAllHospitalsCountQuery;
use App\Directory\Application\Query\ListAllDoctorsBasicQuery;
use App\Directory\Application\Query\ListAllHospitalsQuery;
use App\Emergency\Application\DTO\EmergencyRequestDto;
use App\Emergency\Application\Query\ListEmergencyRequestsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class GetSystemDashboardOverviewHandler
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(GetSystemDashboardOverviewQuery $query): SystemDashboardOverviewDto
    {
        /** @var list<HospitalSummaryDto> $hospitalDtos */
        $hospitalDtos = $this->queries->ask(new ListAllHospitalsQuery());
        $totalHospitals = (int) $this->queries->ask(new GetAllHospitalsCountQuery());

        $hospitalRows = [];
        foreach ($hospitalDtos as $h) {
            $hospitalRows[] = [
                'hospital_id' => $h->hospitalId,
                'name' => $h->name,
                'location' => $h->location,
                'specialty' => $h->specialty,
                'contact' => $h->contact,
                'rating' => $h->rating,
                'emergency_services' => $h->emergencyServices,
                'profile_image' => $h->profileImage,
            ];
        }

        /** @var list<DoctorSummaryDto> $doctorDtos */
        $doctorDtos = $this->queries->ask(new ListAllDoctorsBasicQuery());

        $doctorRows = [];
        foreach ($doctorDtos as $d) {
            $doctorRows[] = [
                'doctor_id' => $d->doctorId,
                'name' => $d->name,
                'email' => $d->email,
                'job_type' => $d->jobType,
                'credential' => $d->credential,
                'gender' => $d->gender,
                'consultation_fee' => $d->consultationFee,
                'profile' => $d->profile,
                'profile_image' => $d->profileImage,
                'experience' => $d->experience,
            ];
        }

        /** @var array{total:int, requests:list<EmergencyRequestDto>} $emergencySummary */
        $emergencySummary = $this->queries->ask(new ListEmergencyRequestsQuery());

        $emergencyRows = [];
        foreach ($emergencySummary['requests'] as $req) {
            $emergencyRows[] = [
                'id' => $req->id,
                'patient_name' => $req->patientName,
                'symptoms' => $req->symptoms,
                'division' => $req->division,
                'township' => $req->township,
                'street' => $req->street,
                'latitude' => $req->latitude,
                'longitude' => $req->longitude,
                'submitted_at' => $req->submittedAt,
            ];
        }

        return new SystemDashboardOverviewDto(
            $totalHospitals,
            count($doctorRows),
            $emergencySummary['total'],
            $hospitalRows,
            $doctorRows,
            $emergencyRows
        );
    }
}
