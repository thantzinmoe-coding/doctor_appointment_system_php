<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class GetBookedDatesHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    /** @return list<string> */
    public function __invoke(GetBookedDatesQuery $query): array
    {
        return $this->appointments->findBookedDates($query->doctorId, $query->hospitalId);
    }
}
