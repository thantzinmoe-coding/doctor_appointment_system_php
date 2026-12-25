<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Directory\Application\Query\LookupDoctorCredentialsByEmailQuery;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Domain\Event\UserEmailChangedEvent;

final class UpdateProfileHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AdminRepositoryInterface $admins,
        private readonly QueryBusInterface $queries,
        private readonly EventBusInterface $events
    ) {
    }

    /** @return array{status:string, message?:string, email?:string, emailChanged?:bool} */
    public function __invoke(UpdateProfileCommand $command): array
    {
        $username = trim($command->username);
        $rawEmail = trim($command->email);

        if ($username === '') {
            return ['status' => 'error', 'message' => 'Full name cannot be empty.'];
        }

        $validEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);
        if ($validEmail === false) {
            return ['status' => 'error', 'message' => 'Please enter a valid email address.'];
        }

        $currentUser = $this->users->findById($command->userId);
        if ($currentUser === null) {
            return ['status' => 'error', 'message' => 'Account not found.'];
        }

        $currentEmail = $currentUser->email();
        $emailChanged = strtolower($validEmail) !== strtolower($currentEmail);

        if ($emailChanged) {
            $existingUser = $this->users->findByEmail($validEmail);
            if ($existingUser !== null && $existingUser->userId() !== $command->userId) {
                return ['status' => 'error', 'message' => 'This email address is already registered to another account.'];
            }

            if ($this->admins->findByEmail($validEmail) !== null) {
                return ['status' => 'error', 'message' => 'This email address is already registered to another account.'];
            }

            if ($this->queries->ask(new LookupDoctorCredentialsByEmailQuery($validEmail)) !== null) {
                return ['status' => 'error', 'message' => 'This email address is already registered to another account.'];
            }
        }

        $targetEmail = $emailChanged ? $validEmail : $currentEmail;
        if ($this->users->updateProfile($command->userId, $username, $targetEmail)) {
            if ($emailChanged) {
                $this->events->dispatch(new UserEmailChangedEvent($currentEmail, $targetEmail));
            }

            return [
                'status' => 'success',
                'message' => 'Profile updated successfully.',
                'email' => $targetEmail,
                'emailChanged' => $emailChanged,
            ];
        }

        return ['status' => 'error', 'message' => 'Failed to update profile.'];
    }
}
