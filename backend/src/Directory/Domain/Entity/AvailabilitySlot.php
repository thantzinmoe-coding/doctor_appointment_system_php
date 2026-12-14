<?php

declare(strict_types=1);

namespace App\Directory\Domain\Entity;

final class AvailabilitySlot
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $doctorId,
        private readonly int $hospitalId,
        private readonly string $availableDay,
        private readonly string $availableTime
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

    public function availableDay(): string
    {
        return $this->availableDay;
    }

    public function availableTime(): string
    {
        return $this->availableTime;
    }
}
