<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Directory\Application\DTO\DoctorCredentialDto;
use App\Directory\Application\Query\LookupDoctorCredentialsByEmailQuery;
use App\Identity\Application\DTO\AuthResultDto;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\Bus\QueryBusInterface;

final class AuthenticateHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AdminRepositoryInterface $admins,
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(AuthenticateCommand $command): AuthResultDto
    {
        $validEmail = filter_var($command->email, FILTER_VALIDATE_EMAIL);
        if ($validEmail === false || $command->password === '') {
            return new AuthResultDto('error', 'Invalid input data');
        }

        // 1. Check patients/users table
        $user = $this->users->findByEmail($validEmail);
        if ($user !== null) {
            if (!$user->isVerified()) {
                return new AuthResultDto('verify', 'Please verify your account first');
            }
            if (password_verify($command->password, $user->passwordHash())) {
                return new AuthResultDto('user', 'Login successful', $user->userId(), $validEmail, 'user');
            }
            return new AuthResultDto('error', 'Invalid password');
        }

        // 2. Check Directory doctors via public Application Query contract
        /** @var DoctorCredentialDto|null $doctor */
        $doctor = $this->queries->ask(new LookupDoctorCredentialsByEmailQuery($validEmail));
        if ($doctor !== null) {
            if (password_verify($command->password, $doctor->passwordHash)) {
                return new AuthResultDto('doctor', 'Login successful', $doctor->doctorId, $validEmail, 'doctor');
            }
            return new AuthResultDto('error', 'Invalid password');
        }

        // 3. Check admins table
        $admin = $this->admins->findByEmail($validEmail);
        if ($admin !== null) {
            if (password_verify($command->password, $admin->passwordHash())) {
                return new AuthResultDto(
                    $admin->role(),
                    'Login successful',
                    $admin->adminId(),
                    $validEmail,
                    $admin->role(),
                    $admin->hospitalId()
                );
            }
            return new AuthResultDto('error', 'Invalid password');
        }

        return new AuthResultDto('error', 'Invalid email');
    }
}
