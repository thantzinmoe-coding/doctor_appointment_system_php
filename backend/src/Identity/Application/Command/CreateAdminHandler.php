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
        $name = trim($command->name);
        $validEmail = filter_var(trim($command->email), FILTER_VALIDATE_EMAIL);
        $role = trim($command->role);

        if ($name === '' || $validEmail === false) {
            return ['status' => 'error', 'message' => 'Valid admin name and email are required.'];
        }

        if (strlen($command->password) < 8) {
            return ['status' => 'error', 'message' => 'Password must be at least 8 characters long.'];
        }

        if (!in_array($role, ['hospital', 'system'], true)) {
            return ['status' => 'error', 'message' => 'Invalid admin role.'];
        }

        if ($role === 'hospital' && ($command->hospitalId === null || $command->hospitalId <= 0)) {
            return ['status' => 'error', 'message' => 'Please select a hospital for hospital admin accounts.'];
        }

        if ($this->admins->findByEmail($validEmail) !== null) {
            return ['status' => 'error', 'message' => 'An admin account with this email already exists.'];
        }

        $hashed = password_hash($command->password, PASSWORD_DEFAULT);
        $hospitalId = $role === 'hospital' ? $command->hospitalId : 0;

        if ($this->admins->create($name, $validEmail, $hashed, $hospitalId, $role)) {
            return ['status' => 'success', 'message' => 'Admin account created'];
        }

        return ['status' => 'error', 'message' => 'Failed to create admin account'];
    }
}
