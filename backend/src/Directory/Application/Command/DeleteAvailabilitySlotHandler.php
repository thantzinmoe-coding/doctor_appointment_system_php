<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;

final class DeleteAvailabilitySlotHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    public function __invoke(DeleteAvailabilitySlotCommand $command): bool
    {
        return $this->availability->deleteById($command->slotId);
    }
}
