<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Domain\Event\OtpIssuedEvent;

final class RequestPasswordResetHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly OtpStoreInterface $otpStore,
        private readonly EventBusInterface $events
    ) {
    }

    /** @return array{valid:bool, message:string, email_sent?:bool} */
    public function __invoke(RequestPasswordResetCommand $command): array
    {
        $sanitized = filter_var($command->email, FILTER_SANITIZE_EMAIL);
        if (!$sanitized) {
            return ['valid' => false, 'message' => 'Invalid email address!'];
        }

        $user = $this->users->findByEmail($sanitized);
        if ($user === null) {
            return ['valid' => false, 'message' => 'Email not found!'];
        }

        $otp = random_int(100000, 999999);
        $this->otpStore->storeAccountOtp($sanitized, $otp, 'forget');

        $event = new OtpIssuedEvent($sanitized, $otp);
        $this->events->dispatch($event);

        if (!$event->emailSent) {
            $this->otpStore->deleteAccountOtp($sanitized);
            return ['valid' => false, 'message' => 'Failed to send OTP!', 'email_sent' => false];
        }

        return ['valid' => true, 'message' => 'OTP sent successfully to your email!', 'email_sent' => true];
    }
}
