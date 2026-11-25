<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Repository\AdminRepositoryInterface;

final class CreateAdminHandler
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(CreateAdminCommand $command): array
    {
        $validEmail = filter_var($command->email, FILTER_VALIDATE_EMAIL);
        $hashed = password_hash($command->password, PASSWORD_DEFAULT);

        if ($validEmail !== false && $this->admins->create($command->name, $validEmail, $hashed, $command->hospitalId, $command->role)) {
            return ['status' => 'success', 'message' => 'Admin account created'];
        }

        return ['status' => 'error', 'message' => 'Failed to create admin account'];
    }
}
