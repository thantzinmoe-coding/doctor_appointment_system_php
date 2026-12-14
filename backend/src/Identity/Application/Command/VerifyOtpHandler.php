<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Domain\Event\PatientRegisteredEvent;

final class VerifyOtpHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly OtpStoreInterface $otpStore,
        private readonly EventBusInterface $events
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(VerifyOtpCommand $command): array
    {
        $user = $this->users->findByEmail($command->email);
        if ($user === null) {
            return ['status' => 'error', 'message' => 'Invalid OTP!'];
        }

        $verification = $this->otpStore->verifyAccountOtp($command->email, $command->otp);
        if (($verification['status'] ?? 'error') !== 'success') {
            return [
                'status' => 'error',
                'message' => (string) ($verification['message'] ?? 'Invalid OTP!'),
            ];
        }

        $this->users->markVerified($command->email);

        $isForgetFlow = $command->content === 'forget' || ($verification['purpose'] ?? '') === 'forget';
        if ($isForgetFlow) {
            $this->otpStore->markPasswordResetVerified($command->email);
        } else {
            $this->events->dispatch(new PatientRegisteredEvent($command->email));
        }

        return ['status' => 'success', 'message' => 'OTP verified!'];
    }
}
