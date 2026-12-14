<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Support;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Application\DTO\CompletedAppointmentItemDto;

/**
 * Maps Appointment Application DTOs into consistent JSON payloads.
 */
final class AppointmentJsonMapper
{
    /** @return array<string, mixed> */
    public static function item(AppointmentItemDto $a): array
    {
        return [
            'id' => $a->id,
            'doctor_id' => $a->doctorId,
            'doctor_name' => $a->doctorName,
            'hospital_id' => $a->hospitalId,
            'hospital_name' => $a->hospitalName,
            'useremail' => $a->userEmail,
            'appointment_date' => $a->appointmentDate,
            'start_time' => $a->startTime,
            'end_time' => $a->endTime,
            'patient_name' => $a->patientName,
            'symptoms' => $a->symptoms,
            'token_number' => $a->tokenNumber,
        ];
    }

    /** @return array<string, mixed> */
    public static function completed(CompletedAppointmentItemDto $c): array
    {
        return [
            'id' => $c->id,
            'doctor_id' => $c->doctorId,
            'hospital_id' => $c->hospitalId,
            'hospital_name' => $c->hospitalName,
            'patient_name' => $c->patientName,
            'appointment_date' => $c->appointmentDate,
            'start_time' => $c->startTime,
            'end_time' => $c->endTime,
            'symptoms' => $c->symptoms,
        ];
    }
}
