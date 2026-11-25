<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

final class OtpIssuedEvent implements DomainEventInterface
{
    public bool $emailSent = false;

    public function __construct(
        public readonly string $recipientEmail,
        public readonly int $otp
    ) {
    }
}
