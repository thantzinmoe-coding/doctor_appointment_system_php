<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Cache;

use App\Identity\Domain\Service\OtpStoreInterface;
use App\Shared\Infrastructure\Cache\RedisClient;

/**
 * Redis-backed OTP store with automatic TTL expiration, SHA-256 OTP hashing, and attempt limits.
 */
final class RedisOtpStore implements OtpStoreInterface
{
    private const MAX_ATTEMPTS = 5;
    private const KEY_PREFIX = 'das:otp:';

    public function __construct(
        private readonly RedisClient $redis
    ) {
    }

    public function storeAccountOtp(string $email, int $otp, string $purpose = 'register', int $ttlSeconds = 600): void
    {
        $payload = json_encode([
            'otp_hash' => hash('sha256', (string) $otp),
            'purpose' => $purpose,
            'attempts' => 0,
            'issued_at' => time(),
        ]);

        if (is_string($payload)) {
            $this->redis->setEx($this->accountOtpKey($email), $ttlSeconds, $payload);
        }
    }

    public function verifyAccountOtp(string $email, int $otp): array
    {
        $key = $this->accountOtpKey($email);
        $raw = $this->redis->get($key);
        if ($raw === null) {
            return ['status' => 'error', 'message' => 'Invalid or expired OTP!'];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $this->redis->del($key);
            return ['status' => 'error', 'message' => 'Invalid or expired OTP!'];
        }

        $attempts = (int) ($data['attempts'] ?? 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->redis->del($key);
            return ['status' => 'error', 'message' => 'Too many failed attempts. Please request a new OTP.'];
        }

        $expectedHash = (string) ($data['otp_hash'] ?? '');
        if ($otp <= 0 || !hash_equals($expectedHash, hash('sha256', (string) $otp))) {
            $attempts++;
            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->redis->del($key);
                return ['status' => 'error', 'message' => 'Too many failed attempts. Please request a new OTP.'];
            }

            $remainingTtl = max(1, $this->redis->ttl($key));
            $data['attempts'] = $attempts;
            $updated = json_encode($data);
            if (is_string($updated)) {
                $this->redis->setEx($key, $remainingTtl, $updated);
            }

            return ['status' => 'error', 'message' => 'Invalid OTP!'];
        }

        $purpose = (string) ($data['purpose'] ?? 'register');
        $this->redis->del($key);

        return [
            'status' => 'success',
            'message' => 'OTP verified!',
            'purpose' => $purpose,
        ];
    }

    public function deleteAccountOtp(string $email): void
    {
        $this->redis->del($this->accountOtpKey($email));
    }

    public function markPasswordResetVerified(string $email, int $ttlSeconds = 900): void
    {
        $this->redis->setEx($this->passwordResetVerifiedKey($email), $ttlSeconds, '1');
    }

    public function consumePasswordResetVerified(string $email): bool
    {
        $key = $this->passwordResetVerifiedKey($email);
        if (!$this->redis->exists($key)) {
            return false;
        }
        $this->redis->del($key);
        return true;
    }

    public function storeEmailChangeOtp(int $userId, string $newEmail, int $otp, int $ttlSeconds = 600): void
    {
        $normalized = $this->normalizeEmail($newEmail);
        $payload = json_encode([
            'email' => $normalized,
            'otp_hash' => hash('sha256', (string) $otp),
            'attempts' => 0,
            'issued_at' => time(),
        ]);

        // Invalidate any previously verified email change marker for this user when issuing a new OTP
        $this->redis->del($this->emailChangeVerifiedKey($userId));

        if (is_string($payload)) {
            $this->redis->setEx($this->emailChangeOtpKey($userId), $ttlSeconds, $payload);
        }
    }

    public function verifyEmailChangeOtp(int $userId, string $email, string $otp): array
    {
        $key = $this->emailChangeOtpKey($userId);
        $raw = $this->redis->get($key);
        if ($raw === null) {
            return ['status' => 'error', 'message' => 'No pending verification code found or code expired. Please request a new OTP.'];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $this->redis->del($key);
            return ['status' => 'error', 'message' => 'Verification code expired. Please request a new OTP.'];
        }

        $normalized = $this->normalizeEmail($email);
        if (($data['email'] ?? '') !== $normalized) {
            return ['status' => 'error', 'message' => 'Email address does not match the verification request. Please send a new OTP.'];
        }

        $attempts = (int) ($data['attempts'] ?? 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->redis->del($key);
            return ['status' => 'error', 'message' => 'Too many invalid attempts. Please request a new OTP.'];
        }

        $cleanOtp = trim($otp);
        $expectedHash = (string) ($data['otp_hash'] ?? '');
        if ($cleanOtp === '' || !hash_equals($expectedHash, hash('sha256', $cleanOtp))) {
            $attempts++;
            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->redis->del($key);
                return ['status' => 'error', 'message' => 'Too many invalid attempts. Please request a new OTP.'];
            }

            $remainingTtl = max(1, $this->redis->ttl($key));
            $data['attempts'] = $attempts;
            $updated = json_encode($data);
            if (is_string($updated)) {
                $this->redis->setEx($key, $remainingTtl, $updated);
            }

            return ['status' => 'error', 'message' => 'Invalid verification code. Please check your email and try again.'];
        }

        $this->redis->del($key);
        $this->redis->setEx($this->emailChangeVerifiedKey($userId), 900, $normalized);

        return ['status' => 'success', 'message' => 'Email verified successfully! You can now save your changes.'];
    }

    public function deleteEmailChangeOtp(int $userId): void
    {
        $this->redis->del($this->emailChangeOtpKey($userId));
    }

    public function getVerifiedEmailChange(int $userId): ?string
    {
        $val = $this->redis->get($this->emailChangeVerifiedKey($userId));
        return ($val !== null && $val !== '') ? $val : null;
    }

    public function clearVerifiedEmailChange(int $userId): void
    {
        $this->redis->del($this->emailChangeVerifiedKey($userId), $this->emailChangeOtpKey($userId));
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private function accountOtpKey(string $email): string
    {
        return self::KEY_PREFIX . 'account:' . $this->normalizeEmail($email);
    }

    private function passwordResetVerifiedKey(string $email): string
    {
        return self::KEY_PREFIX . 'reset_verified:' . $this->normalizeEmail($email);
    }

    private function emailChangeOtpKey(int $userId): string
    {
        return self::KEY_PREFIX . 'email_change:' . $userId;
    }

    private function emailChangeVerifiedKey(int $userId): string
    {
        return self::KEY_PREFIX . 'email_verified:' . $userId;
    }
}
