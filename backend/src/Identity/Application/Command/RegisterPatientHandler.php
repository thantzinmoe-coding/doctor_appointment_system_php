<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Domain\Event\OtpIssuedEvent;

final class RegisterPatientHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly OtpStoreInterface $otpStore,
        private readonly EventBusInterface $events
    ) {
    }

    /** @return array{status:string, message:string, user_id?:int, email?:string, email_sent?:bool} */
    public function __invoke(RegisterPatientCommand $command): array
    {
        $validEmail = filter_var($command->email, FILTER_VALIDATE_EMAIL);
        if ($command->username === '' || $validEmail === false || $command->password === '' || strlen($command->password) < 8) {
            $errorMsg = strlen($command->password) < 8
                ? 'Password must be at least 8 characters long'
                : 'Invalid input data';
            return ['status' => 'error', 'message' => $errorMsg];
        }

        if ($this->users->findByEmail($validEmail) !== null) {
            return ['status' => 'error', 'message' => 'User already exists'];
        }

        $otp = ($command->otp >= 100000 && $command->otp <= 999999)
            ? $command->otp
            : random_int(100000, 999999);

        $hashedPassword = password_hash($command->password, PASSWORD_DEFAULT);
        $userId = $this->users->create($command->username, $validEmail, $hashedPassword, 0, 'unverified');
        if ($userId === null) {
            return ['status' => 'error', 'message' => 'Error creating account'];
        }

        $this->otpStore->storeAccountOtp($validEmail, $otp, 'register');

        $event = new OtpIssuedEvent($validEmail, $otp);
        $this->events->dispatch($event);

        if (!$event->emailSent) {
            $this->otpStore->deleteAccountOtp($validEmail);
            return ['status' => 'error', 'message' => 'Failed to send verification email', 'email_sent' => false];
        }

        return [
            'status' => 'success',
            'message' => 'Please verify your account!',
            'user_id' => $userId,
            'email' => $validEmail,
            'email_sent' => true,
        ];
    }
}
