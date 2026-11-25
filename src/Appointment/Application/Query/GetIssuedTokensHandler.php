<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class GetIssuedTokensHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    /** @return list<int> */
    public function __invoke(GetIssuedTokensQuery $query): array
    {
        return $this->appointments->findTokens($query->doctorId, $query->hospitalId);
    }
}
