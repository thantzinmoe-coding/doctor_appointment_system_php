<?php

declare(strict_types=1);

namespace App\Backoffice\Application\DTO;

final class HospitalDashboardOverviewDto
{
    /**
     * @param list<array{
     *   id:int,
     *   doctor_id:int,
     *   name:string,
     *   job_type:string,
     *   available_day:string,
     *   available_time:string,
     *   total_appointments:int
     * }> $doctors
     * @param list<array{
     *   id:int,
     *   patient_name:string,
     *   symptoms:string,
     *   division:string,
     *   township:string,
     *   street:string,
     *   latitude:?string,
     *   longitude:?string,
     *   submitted_at:string
     * }> $emergencyRequests
     */
    public function __construct(
        public readonly int $totalDoctors,
        public readonly int $totalAppointments,
        public readonly int $totalEmergencies,
        public readonly array $doctors,
        public readonly array $emergencyRequests
    ) {
    }
}
