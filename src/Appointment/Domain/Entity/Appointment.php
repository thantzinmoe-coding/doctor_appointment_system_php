<?php

declare(strict_types=1);

namespace App\Appointment\Domain\Entity;

final class Appointment
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $doctorId,
        private readonly int $hospitalId,
        private readonly string $userEmail,
        private readonly string $appointmentDate,
        private readonly string $startTime,
        private readonly string $endTime,
        private readonly string $patientName,
        private readonly string $symptoms,
        private readonly int $tokenNumber
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function doctorId(): int
    {
        return $this->doctorId;
    }

    public function hospitalId(): int
    {
        return $this->hospitalId;
    }

    public function userEmail(): string
    {
        return $this->userEmail;
    }

    public function appointmentDate(): string
    {
        return $this->appointmentDate;
    }

    public function startTime(): string
    {
        return $this->startTime;
    }

    public function endTime(): string
    {
        return $this->endTime;
    }

    public function patientName(): string
    {
        return $this->patientName;
    }

    public function symptoms(): string
    {
        return $this->symptoms;
    }

    public function tokenNumber(): int
    {
        return $this->tokenNumber;
    }
}
