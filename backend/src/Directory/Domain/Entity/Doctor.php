<?php

declare(strict_types=1);

namespace App\Directory\Domain\Entity;

final class Doctor
{
    public function __construct(
        private readonly ?int $doctorId,
        private readonly string $name,
        private readonly string $email,
        private readonly string $passwordHash,
        private readonly string $jobType,
        private readonly string $credential,
        private readonly string $gender,
        private readonly float $consultationFee,
        private readonly string $profile,
        private readonly string $profileImage,
        private readonly string $experience
    ) {
    }

    public function doctorId(): ?int
    {
        return $this->doctorId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function jobType(): string
    {
        return $this->jobType;
    }

    public function credential(): string
    {
        return $this->credential;
    }

    public function gender(): string
    {
        return $this->gender;
    }

    public function consultationFee(): float
    {
        return $this->consultationFee;
    }

    public function profile(): string
    {
        return $this->profile;
    }

    public function profileImage(): string
    {
        return $this->profileImage;
    }

    public function experience(): string
    {
        return $this->experience;
    }
}
