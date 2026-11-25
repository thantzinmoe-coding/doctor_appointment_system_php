<?php

declare(strict_types=1);

namespace App\Backoffice\Application\Query;

use App\Appointment\Application\Query\CountDoctorAppointmentsQuery;
use App\Backoffice\Application\DTO\HospitalDashboardOverviewDto;
use App\Directory\Application\DTO\HospitalDoctorOverviewDto;
use App\Directory\Application\Query\GetHospitalAvailabilitySummaryQuery;
use App\Emergency\Application\DTO\EmergencyRequestDto;
use App\Emergency\Application\Query\ListHospitalEmergencyRequestsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class GetHospitalDashboardOverviewHandler
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(GetHospitalDashboardOverviewQuery $query): HospitalDashboardOverviewDto
    {
        /** @var array{totalDoctors:int, doctors:list<HospitalDoctorOverviewDto>} $directorySummary */
        $directorySummary = $this->queries->ask(new GetHospitalAvailabilitySummaryQuery($query->hospitalId));

        $totalAppointments = 0;
        $doctorRows = [];
        $countCache = [];

        foreach ($directorySummary['doctors'] as $slot) {
            if (!isset($countCache[$slot->doctorId])) {
                $countCache[$slot->doctorId] = (int) $this->queries->ask(
                    new CountDoctorAppointmentsQuery($slot->doctorId)
                );
            }
            $doctorAppointments = $countCache[$slot->doctorId];
            $totalAppointments += $doctorAppointments;

            $doctorRows[] = [
                'id' => $slot->availabilityId,
                'doctor_id' => $slot->doctorId,
                'name' => $slot->doctorName,
                'job_type' => $slot->jobType,
                'available_day' => $slot->availableDay,
                'available_time' => $slot->availableTime,
                'total_appointments' => $doctorAppointments,
            ];
        }

        /** @var array{total:int, requests:list<EmergencyRequestDto>} $emergencySummary */
        $emergencySummary = $this->queries->ask(new ListHospitalEmergencyRequestsQuery($query->hospitalId));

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

        return new HospitalDashboardOverviewDto(
            $directorySummary['totalDoctors'],
            $totalAppointments,
            $emergencySummary['total'],
            $doctorRows,
            $emergencyRows
        );
    }
}
