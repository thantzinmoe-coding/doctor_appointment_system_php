<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final class VerifyOtpCommand
{
    public function __construct(
        public readonly string $email,
        public readonly int $otp,
        public readonly string $content
    ) {
    }
}
