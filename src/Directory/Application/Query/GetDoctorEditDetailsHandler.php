<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class GetDoctorEditDetailsHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors,
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    /** @return array{doctor_id:int, name:string, job_type:string, available_day:string, available_time:string}|null */
    public function __invoke(GetDoctorEditDetailsQuery $query): ?array
    {
        $doctor = $this->doctors->findById($query->doctorId);
        if ($doctor === null) {
            return null;
        }
        $slots = $this->availability->findByDoctorId($query->doctorId);
        if ($slots === []) {
            return null;
        }

        $days = [];
        $times = [];
        foreach ($slots as $slot) {
            $days[] = $slot->availableDay();
            $times[] = $slot->availableTime();
        }

        return [
            'doctor_id' => $doctor->doctorId() ?? 0,
            'name' => $doctor->name(),
            'job_type' => $doctor->jobType(),
            'available_day' => implode(',', $days),
            'available_time' => implode(',', $times),
        ];
    }
}
