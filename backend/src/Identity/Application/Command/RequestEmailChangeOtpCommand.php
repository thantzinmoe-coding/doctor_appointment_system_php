<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

/**
 * Requests a 6-digit OTP verification code to be sent to a user's proposed new email address.
 */
final class RequestEmailChangeOtpCommand
{
    public function __construct(
        public readonly int $userId,
        public readonly string $newEmail,
        public readonly int $otp
    ) {
    }
}
