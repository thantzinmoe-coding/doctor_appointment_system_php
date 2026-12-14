<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\AvailabilitySlotDto;
use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;

final class GetDoctorAvailabilityHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    /** @return list<AvailabilitySlotDto> */
    public function __invoke(GetDoctorAvailabilityQuery $query): array
    {
        $slots = [];
        if ($query->doctorId !== null) {
            $slots = $this->availability->findByDoctorId($query->doctorId);
        } elseif ($query->hospitalId !== null) {
            $slots = $this->availability->findByHospitalId($query->hospitalId);
        }

        $dtos = [];
        foreach ($slots as $slot) {
            $dtos[] = new AvailabilitySlotDto(
                $slot->id() ?? 0,
                $slot->doctorId(),
                $slot->hospitalId(),
                $slot->availableDay(),
                $slot->availableTime()
            );
        }
        return $dtos;
    }
}
