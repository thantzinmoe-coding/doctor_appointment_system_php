<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Directory\Application\Query\LookupDoctorCredentialsByEmailQuery;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Domain\Event\UserEmailChangedEvent;

final class UpdateProfileHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AdminRepositoryInterface $admins,
        private readonly QueryBusInterface $queries,
        private readonly OtpStoreInterface $otpStore,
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

        if (!$currentUser->isVerified()) {
            return ['status' => 'error', 'message' => 'Only verified accounts can edit profile details.'];
        }

        $currentEmail = $currentUser->email();
        $emailChanged = strtolower($validEmail) !== strtolower($currentEmail);

        if ($emailChanged) {
            $verifiedEmail = $this->otpStore->getVerifiedEmailChange($command->userId);
            if ($verifiedEmail === null || strtolower(trim($verifiedEmail)) !== strtolower($validEmail)) {
                return [
                    'status' => 'error',
                    'message' => 'Only a verified email address can be saved. Please verify your new email with the OTP code first.',
                ];
            }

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
                $this->otpStore->clearVerifiedEmailChange($command->userId);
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
