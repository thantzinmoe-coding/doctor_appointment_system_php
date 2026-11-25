<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DoctorCredentialDto;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class LookupDoctorCredentialsByEmailHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    public function __invoke(LookupDoctorCredentialsByEmailQuery $query): ?DoctorCredentialDto
    {
        $doctor = $this->doctors->findByEmail($query->email);
        if ($doctor === null) {
            return null;
        }

        return new DoctorCredentialDto(
            $doctor->doctorId() ?? 0,
            $doctor->email(),
            $doctor->passwordHash()
        );
    }
}
