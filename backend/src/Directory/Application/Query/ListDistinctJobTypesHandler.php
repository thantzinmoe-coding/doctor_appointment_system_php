<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class ListDistinctJobTypesHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    /** @return list<string> */
    public function __invoke(ListDistinctJobTypesQuery $query): array
    {
        return $this->doctors->findDistinctJobTypes();
    }
}
