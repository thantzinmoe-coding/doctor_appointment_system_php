<?php

declare(strict_types=1);

namespace App\Directory\Application\DTO;

use App\Directory\Domain\Entity\Doctor;
use App\Directory\Domain\Entity\Hospital;

final class DirectoryDtoMapper
{
    public static function doctorToSummary(Doctor $doctor): DoctorSummaryDto
    {
        return new DoctorSummaryDto(
            $doctor->doctorId() ?? 0,
            $doctor->name(),
            $doctor->jobType(),
            $doctor->credential(),
            $doctor->gender(),
            $doctor->consultationFee(),
            $doctor->profile(),
            $doctor->profileImage(),
            $doctor->experience(),
            $doctor->email()
        );
    }

    public static function hospitalToSummary(Hospital $hospital): HospitalSummaryDto
    {
        return new HospitalSummaryDto(
            $hospital->hospitalId() ?? 0,
            $hospital->name(),
            $hospital->location(),
            $hospital->specialty(),
            $hospital->contact(),
            $hospital->rating(),
            $hospital->emergencyServices(),
            $hospital->profileImage()
        );
    }
}
