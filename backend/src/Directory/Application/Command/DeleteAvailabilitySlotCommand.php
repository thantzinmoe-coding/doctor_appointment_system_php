<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

final class DeleteAvailabilitySlotCommand
{
    public function __construct(
        public readonly int $slotId
    ) {
    }
}
