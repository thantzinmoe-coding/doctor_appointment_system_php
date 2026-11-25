<?php

declare(strict_types=1);

namespace App\Directory\Domain\Entity;

final class Hospital
{
    public function __construct(
        private readonly ?int $hospitalId,
        private readonly string $name,
        private readonly string $location,
        private readonly ?string $specialty,
        private readonly ?string $contact,
        private readonly ?float $rating,
        private readonly ?int $emergencyServices,
        private readonly string $profileImage
    ) {
    }

    public function hospitalId(): ?int
    {
        return $this->hospitalId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function location(): string
    {
        return $this->location;
    }

    public function specialty(): ?string
    {
        return $this->specialty;
    }

    public function contact(): ?string
    {
        return $this->contact;
    }

    public function rating(): ?float
    {
        return $this->rating;
    }

    public function emergencyServices(): ?int
    {
        return $this->emergencyServices;
    }

    public function profileImage(): string
    {
        return $this->profileImage;
    }
}
