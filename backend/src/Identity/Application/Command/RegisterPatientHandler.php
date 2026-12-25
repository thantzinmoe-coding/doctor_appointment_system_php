<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Directory\Application\Query\LookupDoctorCredentialsByEmailQuery;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Domain\Event\PatientRegisteredEvent;

final class RegisterPatientHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AdminRepositoryInterface $admins,
        private readonly QueryBusInterface $queries,
        private readonly EventBusInterface $events
    ) {
    }

    /** @return array{status:string, message:string, user_id?:int, email?:string} */
    public function __invoke(RegisterPatientCommand $command): array
    {
        $username = trim($command->username);
        $validEmail = filter_var(trim($command->email), FILTER_VALIDATE_EMAIL);
        if ($username === '' || $validEmail === false || $command->password === '' || strlen($command->password) < 8) {
            $errorMsg = strlen($command->password) < 8
                ? 'Password must be at least 8 characters long'
                : 'Invalid input data';
            return ['status' => 'error', 'message' => $errorMsg];
        }

        if (
            $this->users->findByEmail($validEmail) !== null
            || $this->admins->findByEmail($validEmail) !== null
            || $this->queries->ask(new LookupDoctorCredentialsByEmailQuery($validEmail)) !== null
        ) {
            return ['status' => 'error', 'message' => 'User already exists'];
        }

        $hashedPassword = password_hash($command->password, PASSWORD_DEFAULT);
        $userId = $this->users->create($username, $validEmail, $hashedPassword, 'verified');
        if ($userId === null) {
            return ['status' => 'error', 'message' => 'Error creating account'];
        }

        $this->events->dispatch(new PatientRegisteredEvent($validEmail));

        return [
            'status' => 'success',
            'message' => 'Account created successfully!',
            'user_id' => $userId,
            'email' => $validEmail,
        ];
    }
}
