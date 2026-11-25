<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Service\OtpStoreInterface;

/**
 * Verifies a pending profile email-change OTP against Redis and records a short-lived verified marker.
 */
final class VerifyEmailChangeOtpHandler
{
    public function __construct(
        private readonly OtpStoreInterface $otpStore
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(VerifyEmailChangeOtpCommand $command): array
    {
        return $this->otpStore->verifyEmailChangeOtp($command->userId, $command->email, $command->otp);
    }
}
