<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Directory\Application\Query\LookupDoctorCredentialsByEmailQuery;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Domain\Event\OtpIssuedEvent;

/**
 * Validates a proposed new email address, stores a hashed OTP in Redis, and emails it.
 */
final class RequestEmailChangeOtpHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AdminRepositoryInterface $admins,
        private readonly QueryBusInterface $queries,
        private readonly OtpStoreInterface $otpStore,
        private readonly EventBusInterface $events
    ) {
    }

    /** @return array{status:string, message:string, email?:string} */
    public function __invoke(RequestEmailChangeOtpCommand $command): array
    {
        $currentUser = $this->users->findById($command->userId);
        if ($currentUser === null) {
            return ['status' => 'error', 'message' => 'Account not found.'];
        }

        if (!$currentUser->isVerified()) {
            return ['status' => 'error', 'message' => 'Your current account email must be verified first.'];
        }

        $trimmed = trim($command->newEmail);
        $validEmail = filter_var($trimmed, FILTER_VALIDATE_EMAIL);
        if ($validEmail === false) {
            return ['status' => 'error', 'message' => 'Please enter a valid email address.'];
        }

        if (strtolower($validEmail) === strtolower($currentUser->email())) {
            return ['status' => 'error', 'message' => 'This is already your current verified email address.'];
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

        $this->otpStore->storeEmailChangeOtp($command->userId, $validEmail, $command->otp);

        $event = new OtpIssuedEvent($validEmail, $command->otp);
        $this->events->dispatch($event);

        if (!$event->emailSent) {
            $this->otpStore->deleteEmailChangeOtp($command->userId);
            return ['status' => 'error', 'message' => 'Failed to send verification email. Please check the address and try again.'];
        }

        return [
            'status' => 'success',
            'message' => 'A 6-digit verification code has been sent to ' . $validEmail . '.',
            'email' => $validEmail,
        ];
    }
}
