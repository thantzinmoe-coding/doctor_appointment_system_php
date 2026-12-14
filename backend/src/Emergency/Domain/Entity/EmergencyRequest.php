<?php

declare(strict_types=1);

namespace App\Emergency\Domain\Entity;

final class EmergencyRequest
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $patientName,
        private readonly string $symptoms,
        private readonly int $hospitalId,
        private readonly string $division,
        private readonly string $township,
        private readonly string $street,
        private readonly ?float $latitude,
        private readonly ?float $longitude,
        private readonly ?string $submittedAt = null
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function patientName(): string
    {
        return $this->patientName;
    }

    public function symptoms(): string
    {
        return $this->symptoms;
    }

    public function hospitalId(): int
    {
        return $this->hospitalId;
    }

    public function division(): string
    {
        return $this->division;
    }

    public function township(): string
    {
        return $this->township;
    }

    public function street(): string
    {
        return $this->street;
    }

    public function latitude(): ?float
    {
        return $this->latitude;
    }

    public function longitude(): ?float
    {
        return $this->longitude;
    }

    public function submittedAt(): ?string
    {
        return $this->submittedAt;
    }
}
