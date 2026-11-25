<?php

declare(strict_types=1);

namespace App\Identity\Domain\Service;

/**
 * Port for ephemeral OTP storage, verification, attempt limiting, and short-lived verification proofs.
 */
interface OtpStoreInterface
{
    public function storeAccountOtp(string $email, int $otp, string $purpose = 'register', int $ttlSeconds = 600): void;

    /** @return array{status:string, message:string, purpose?:string} */
    public function verifyAccountOtp(string $email, int $otp): array;

    public function deleteAccountOtp(string $email): void;

    public function markPasswordResetVerified(string $email, int $ttlSeconds = 900): void;

    public function consumePasswordResetVerified(string $email): bool;

    public function storeEmailChangeOtp(int $userId, string $newEmail, int $otp, int $ttlSeconds = 600): void;

    /** @return array{status:string, message:string} */
    public function verifyEmailChangeOtp(int $userId, string $email, string $otp): array;

    public function deleteEmailChangeOtp(int $userId): void;

    public function getVerifiedEmailChange(int $userId): ?string;

    public function clearVerifiedEmailChange(int $userId): void;
}
