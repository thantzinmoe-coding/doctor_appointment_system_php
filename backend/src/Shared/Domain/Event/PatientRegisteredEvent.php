<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

final class PatientRegisteredEvent implements DomainEventInterface
{
    public function __construct(
        public readonly string $recipientEmail
    ) {
    }
}
