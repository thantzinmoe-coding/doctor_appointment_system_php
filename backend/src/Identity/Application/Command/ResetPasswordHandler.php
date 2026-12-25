<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Repository\UserRepositoryInterface;

final class ResetPasswordHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(ResetPasswordCommand $command): array
    {
        $validEmail = filter_var(trim($command->email), FILTER_VALIDATE_EMAIL);
        if ($validEmail === false) {
            return ['status' => 'error', 'message' => 'Please enter a valid email address.'];
        }

        if (strlen($command->newPassword) < 8) {
            return ['status' => 'error', 'message' => 'Password must be at least 8 characters long.'];
        }

        if ($this->users->findByEmail($validEmail) === null) {
            return ['status' => 'error', 'message' => 'Email not found!'];
        }

        $hashedPassword = password_hash($command->newPassword, PASSWORD_DEFAULT);

        if ($this->users->resetPassword($validEmail, $hashedPassword)) {
            return ['status' => 'success', 'message' => 'Password changed successfully!'];
        }

        return ['status' => 'error', 'message' => 'Something went wrong!'];
    }
}
