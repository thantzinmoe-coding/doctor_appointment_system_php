<?php

declare(strict_types=1);

namespace App\Backoffice\Application\DTO;

final class SystemDashboardOverviewDto
{
    /**
     * @param list<array{
     *   hospital_id:int,
     *   name:string,
     *   location:string,
     *   specialty:?string,
     *   contact:?string,
     *   rating:?float,
     *   emergency_services:int,
     *   profile_image:?string
     * }> $hospitals
     * @param list<array{
     *   doctor_id:int,
     *   name:string,
     *   email:string,
     *   job_type:string,
     *   credential:string,
     *   gender:string,
     *   consultation_fee:float,
     *   profile:string,
     *   profile_image:string,
     *   experience:string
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
        public readonly int $totalHospitals,
        public readonly int $totalDoctors,
        public readonly int $totalEmergencyRequests,
        public readonly array $hospitals,
        public readonly array $doctors,
        public readonly array $emergencyRequests
    ) {
    }
}
