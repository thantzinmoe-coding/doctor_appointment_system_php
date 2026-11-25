<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Domain\Event\OtpIssuedEvent;

final class ResendOtpHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly OtpStoreInterface $otpStore,
        private readonly EventBusInterface $events
    ) {
    }

    /** @return array{status:string, message:string, email_sent?:bool} */
    public function __invoke(ResendOtpCommand $command): array
    {
        $user = $this->users->findByEmail($command->email);
        if ($user === null) {
            return ['status' => 'error', 'message' => 'Account not found!'];
        }

        $otp = ($command->otp >= 100000 && $command->otp <= 999999)
            ? $command->otp
            : random_int(100000, 999999);

        $purpose = $user->isVerified() ? 'forget' : 'register';
        $this->otpStore->storeAccountOtp($command->email, $otp, $purpose);

        $event = new OtpIssuedEvent($command->email, $otp);
        $this->events->dispatch($event);

        if (!$event->emailSent) {
            $this->otpStore->deleteAccountOtp($command->email);
            return ['status' => 'error', 'message' => 'Error sending mail', 'email_sent' => false];
        }

        return ['status' => 'success', 'message' => 'OTP sent successfully', 'email_sent' => true];
    }
}
