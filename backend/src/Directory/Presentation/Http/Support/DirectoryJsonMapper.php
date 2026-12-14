<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Support;

use App\Directory\Application\DTO\AvailabilitySlotDto;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Shared\Application\Support\MediaUrl;

/**
 * Maps Directory Application DTOs into consistent JSON response payloads.
 */
final class DirectoryJsonMapper
{
    /** @return array<string, mixed> */
    public static function doctor(DoctorSummaryDto $d): array
    {
        return [
            'doctor_id' => $d->doctorId,
            'name' => $d->name,
            'job_type' => $d->jobType,
            'credential' => $d->credential,
            'gender' => $d->gender,
            'consultation_fee' => $d->consultationFee,
            'profile' => $d->profile,
            'profile_image' => MediaUrl::resolve($d->profileImage),
            'experience' => $d->experience,
            'email' => $d->email,
        ];
    }

    /** @return array<string, mixed> */
    public static function hospital(HospitalSummaryDto $h): array
    {
        return [
            'hospital_id' => $h->hospitalId,
            'name' => $h->name,
            'location' => $h->location,
            'specialty' => $h->specialty,
            'contact' => $h->contact,
            'rating' => $h->rating,
            'emergency_services' => $h->emergencyServices,
            'profile_image' => MediaUrl::resolve($h->profileImage, '/uploads/hospital1.jpg'),
        ];
    }

    /** @return array<string, mixed> */
    public static function slot(AvailabilitySlotDto $s): array
    {
        return [
            'id' => $s->id,
            'doctor_id' => $s->doctorId,
            'hospital_id' => $s->hospitalId,
            'available_day' => $s->availableDay,
            'available_time' => $s->availableTime,
        ];
    }
}
