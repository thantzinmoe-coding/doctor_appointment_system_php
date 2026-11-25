<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Repository\HospitalRepositoryInterface;

final class DeleteHospitalHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals
    ) {
    }

    public function __invoke(DeleteHospitalCommand $command): bool
    {
        return $this->hospitals->delete($command->hospitalId);
    }
}
