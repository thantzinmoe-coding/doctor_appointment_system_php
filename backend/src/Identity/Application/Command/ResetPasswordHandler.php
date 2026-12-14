<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;

final class ResetPasswordHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly OtpStoreInterface $otpStore
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(ResetPasswordCommand $command): array
    {
        $sanitized = filter_var($command->email, FILTER_SANITIZE_EMAIL) ?: '';
        if ($sanitized === '' || strlen($command->newPassword) < 8) {
            return ['status' => 'error', 'message' => 'Invalid email or password!'];
        }

        if (!$this->otpStore->consumePasswordResetVerified($sanitized)) {
            return ['status' => 'error', 'message' => 'Please verify your OTP code before resetting your password.'];
        }

        $hashedPassword = password_hash($command->newPassword, PASSWORD_DEFAULT);

        if ($this->users->resetPassword($sanitized, $hashedPassword)) {
            return ['status' => 'success', 'message' => 'Password changed successfully!'];
        }

        return ['status' => 'error', 'message' => 'Something went wrong!'];
    }
}
