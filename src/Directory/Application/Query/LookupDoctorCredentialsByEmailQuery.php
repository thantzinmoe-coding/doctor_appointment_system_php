<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class LookupDoctorCredentialsByEmailQuery
{
    public function __construct(
        public readonly string $email
    ) {
    }
}
