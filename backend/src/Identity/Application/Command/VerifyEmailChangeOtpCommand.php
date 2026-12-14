<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

/**
 * Verifies a 6-digit OTP sent to a user's proposed new profile email address.
 */
final class VerifyEmailChangeOtpCommand
{
    public function __construct(
        public readonly int $userId,
        public readonly string $email,
        public readonly string $otp
    ) {
    }
}
