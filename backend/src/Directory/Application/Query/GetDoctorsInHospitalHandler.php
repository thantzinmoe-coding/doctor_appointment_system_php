<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DirectoryDtoMapper;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;

final class GetDoctorsInHospitalHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals,
        private readonly AvailabilityRepositoryInterface $availability,
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    /** @return array{hospital_name:string, doctors:list<DoctorSummaryDto>} */
    public function __invoke(GetDoctorsInHospitalQuery $query): array
    {
        $hospital = $this->hospitals->findById($query->hospitalId);
        $hospitalName = $hospital !== null ? $hospital->name() : '';

        $slots = $this->availability->findByHospitalId($query->hospitalId);
        $doctorList = [];
        foreach ($slots as $slot) {
            $doctor = $this->doctors->findById($slot->doctorId());
            if ($doctor !== null) {
                $doctorList[] = DirectoryDtoMapper::doctorToSummary($doctor);
            }
        }

        return [
            'hospital_name' => $hospitalName,
            'doctors' => $doctorList,
        ];
    }
}
