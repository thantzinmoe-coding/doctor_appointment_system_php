<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Directory\Domain\Entity\Doctor;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;
use App\Directory\Infrastructure\Provider\DirectoryServiceProvider;
use App\Identity\Application\Command\AuthenticateCommand;
use App\Identity\Application\Command\RegisterPatientCommand;
use App\Identity\Application\Command\RequestEmailChangeOtpCommand;
use App\Identity\Application\Command\RequestPasswordResetCommand;
use App\Identity\Application\Command\ResendOtpCommand;
use App\Identity\Application\Command\ResetPasswordCommand;
use App\Identity\Application\Command\UpdateProfileCommand;
use App\Identity\Application\Command\VerifyEmailChangeOtpCommand;
use App\Identity\Application\Command\VerifyOtpCommand;
use App\Identity\Domain\Entity\Admin;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;
use App\Identity\Infrastructure\Provider\IdentityServiceProvider;
use App\Notification\Domain\Service\MailerInterface;
use App\Notification\Infrastructure\Provider\NotificationServiceProvider;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\Kernel;
use RuntimeException;

final class IdentityModuleTest
{
    public static function run(): int
    {
        $kernel = new Kernel([
            NotificationServiceProvider::class,
            DirectoryServiceProvider::class,
            IdentityServiceProvider::class,
        ]);
        $container = $kernel->container();

        $userRepo = new class implements UserRepositoryInterface {
            /** @var array<string, User> */
            private array $byEmail = [];

            public function findById(int $userId): ?User
            {
                foreach ($this->byEmail as $u) {
                    if ($u->userId() === $userId) { return $u; }
                }
                return null;
            }
            public function findByEmail(string $email): ?User { return $this->byEmail[$email] ?? null; }
            public function create(string $username, string $email, string $passwordHash, int $otp, string $status): ?int
            {
                $id = count($this->byEmail) + 1;
                $this->byEmail[$email] = new User($id, $username, $email, $passwordHash, $otp, $status);
                return $id;
            }
            public function markVerified(string $email): bool
            {
                $u = $this->byEmail[$email] ?? null;
                if ($u === null) { return false; }
                $this->byEmail[$email] = new User($u->userId(), $u->username(), $u->email(), $u->passwordHash(), 0, 'verified', $u->date(), $u->profileImage());
                return true;
            }
            public function updateOtp(string $email, int $otp): bool { return true; }
            public function setForgetPasswordOtp(string $email, int $otp): bool { return true; }
            public function resetPassword(string $email, string $passwordHash): bool
            {
                $u = $this->byEmail[$email] ?? null;
                if ($u === null) { return false; }
                $this->byEmail[$email] = new User($u->userId(), $u->username(), $u->email(), $passwordHash, 0, 'verified', $u->date(), $u->profileImage());
                return true;
            }
            public function updateProfile(int $userId, string $username, string $email): bool
            {
                foreach ($this->byEmail as $oldKey => $u) {
                    if ($u->userId() === $userId) {
                        unset($this->byEmail[$oldKey]);
                        $this->byEmail[$email] = new User($u->userId(), $username, $email, $u->passwordHash(), $u->otp(), $u->status(), $u->date(), $u->profileImage());
                        return true;
                    }
                }
                return false;
            }
            public function updateProfileImage(int $userId, string $filename): bool { return true; }
        };

        $otpStore = new class implements OtpStoreInterface {
            /** @var array<string, array{otp:int, purpose:string}> */
            public array $accountOtps = [];
            /** @var array<string, bool> */
            public array $resetVerified = [];
            /** @var array<int, array{email:string, otp:string}> */
            public array $emailChangeOtps = [];
            /** @var array<int, string> */
            public array $verifiedEmailChanges = [];

            public function storeAccountOtp(string $email, int $otp, string $purpose = 'register', int $ttlSeconds = 600): void
            {
                $this->accountOtps[strtolower(trim($email))] = ['otp' => $otp, 'purpose' => $purpose];
            }

            public function verifyAccountOtp(string $email, int $otp): array
            {
                $k = strtolower(trim($email));
                $entry = $this->accountOtps[$k] ?? null;
                if ($entry === null || $entry['otp'] !== $otp) {
                    return ['status' => 'error', 'message' => 'Invalid OTP!'];
                }
                unset($this->accountOtps[$k]);
                return ['status' => 'success', 'message' => 'OTP verified!', 'purpose' => $entry['purpose']];
            }

            public function deleteAccountOtp(string $email): void
            {
                unset($this->accountOtps[strtolower(trim($email))]);
            }

            public function markPasswordResetVerified(string $email, int $ttlSeconds = 900): void
            {
                $this->resetVerified[strtolower(trim($email))] = true;
            }

            public function consumePasswordResetVerified(string $email): bool
            {
                $k = strtolower(trim($email));
                if (empty($this->resetVerified[$k])) {
                    return false;
                }
                unset($this->resetVerified[$k]);
                return true;
            }

            public function storeEmailChangeOtp(int $userId, string $newEmail, int $otp, int $ttlSeconds = 600): void
            {
                unset($this->verifiedEmailChanges[$userId]);
                $this->emailChangeOtps[$userId] = ['email' => strtolower(trim($newEmail)), 'otp' => (string) $otp];
            }

            public function verifyEmailChangeOtp(int $userId, string $email, string $otp): array
            {
                $entry = $this->emailChangeOtps[$userId] ?? null;
                $norm = strtolower(trim($email));
                if ($entry === null || $entry['email'] !== $norm || $entry['otp'] !== trim($otp)) {
                    return ['status' => 'error', 'message' => 'Invalid verification code.'];
                }
                unset($this->emailChangeOtps[$userId]);
                $this->verifiedEmailChanges[$userId] = $norm;
                return ['status' => 'success', 'message' => 'Email verified!'];
            }

            public function deleteEmailChangeOtp(int $userId): void
            {
                unset($this->emailChangeOtps[$userId]);
            }

            public function getVerifiedEmailChange(int $userId): ?string
            {
                return $this->verifiedEmailChanges[$userId] ?? null;
            }

            public function clearVerifiedEmailChange(int $userId): void
            {
                unset($this->verifiedEmailChanges[$userId], $this->emailChangeOtps[$userId]);
            }
        };

        $adminRepo = new class implements AdminRepositoryInterface {
            public function findByEmail(string $email): ?Admin
            {
                if ($email === 'sys@das.local') {
                    return new Admin(1, 'SysAdmin', $email, password_hash('adminpass', PASSWORD_DEFAULT), 0, 'system');
                }
                return null;
            }
            public function create(string $adminName, string $email, string $passwordHash, ?int $hospitalId, string $role): bool { return true; }
        };

        $doctorRepo = new class implements DoctorRepositoryInterface {
            public function findById(int $doctorId): ?Doctor { return null; }
            public function findByIdsOrdered(array $doctorIds): array { return []; }
            public function findByEmail(string $email): ?Doctor
            {
                if ($email === 'doc@das.local') {
                    return new Doctor(42, 'Dr. Doc', $email, password_hash('docpass123', PASSWORD_DEFAULT), 'General', 'MBBS', 'Male', 20000.0, 'P', 'img.jpg', '5');
                }
                return null;
            }
            public function findAll(): array { return []; }
            public function findPaginated(int $limit, int $offset): array { return []; }
            public function findDistinctJobTypes(): array { return []; }
            public function search(string $search): array { return []; }
            public function filter(string $jobType, string $gender): array { return []; }
            public function create(Doctor $doctor): bool { return true; }
            public function update(Doctor $doctor): bool { return true; }
            public function updateNameAndJobType(int $doctorId, string $name, string $jobType): bool { return true; }
            public function updateProfile(int $doctorId, string $name, string $jobType, string $gender, string $experience, float $consultationFee): bool { return true; }
            public function updateProfileImage(int $doctorId, string $profileImage): bool { return true; }
            public function delete(int $doctorId): bool { return true; }
        };

        $fakeMailer = new class implements MailerInterface {
            public int $count = 0;
            public function send(string $recipientEmail, string $subject, string $htmlBody): bool { $this->count++; return true; }
        };

        $container->instance(UserRepositoryInterface::class, $userRepo);
        $container->instance(OtpStoreInterface::class, $otpStore);
        $container->instance(AdminRepositoryInterface::class, $adminRepo);
        $container->instance(DoctorRepositoryInterface::class, $doctorRepo);
        $container->instance(MailerInterface::class, $fakeMailer);

        /** @var CommandBusInterface $commands */
        $commands = $container->get(CommandBusInterface::class);

        $reg = $commands->dispatch(new RegisterPatientCommand('Alice', 'alice@example.com', 'password123', 112233));
        if ($reg['status'] !== 'success' || $fakeMailer->count !== 1) {
            throw new RuntimeException('Patient registration + OTP event failed');
        }
        // Verify OTP is stored in OtpStore (Redis) and NOT persisted in users.otp column
        if ($userRepo->findByEmail('alice@example.com')?->otp() !== 0 || !isset($otpStore->accountOtps['alice@example.com'])) {
            throw new RuntimeException('Registration OTP must be stored in OtpStore rather than MySQL users.otp');
        }

        // Unverified login returns 'verify'
        $preVerify = $commands->dispatch(new AuthenticateCommand('alice@example.com', 'password123'));
        if ($preVerify->status !== 'verify') {
            throw new RuntimeException('Expected unverified user status to be verify');
        }

        // Resend replaces OTP in OtpStore
        $resend = $commands->dispatch(new ResendOtpCommand('alice@example.com', 445566));
        if ($resend['status'] !== 'success' || ($otpStore->accountOtps['alice@example.com']['otp'] ?? 0) !== 445566) {
            throw new RuntimeException('ResendOtpCommand failed to update OTP in OtpStore');
        }

        // Old OTP fails; fresh OTP succeeds and consumes key
        $oldVerify = $commands->dispatch(new VerifyOtpCommand('alice@example.com', 112233, 'register'));
        if ($oldVerify['status'] !== 'error') {
            throw new RuntimeException('Old superseded OTP should be rejected');
        }
        $ver = $commands->dispatch(new VerifyOtpCommand('alice@example.com', 445566, 'register'));
        if ($ver['status'] !== 'success' || isset($otpStore->accountOtps['alice@example.com'])) {
            throw new RuntimeException('OTP verification failed or did not consume OTP from store');
        }

        // Patient, Doctor (via Directory contract), Admin login checks
        $patientAuth = $commands->dispatch(new AuthenticateCommand('alice@example.com', 'password123'));
        $doctorAuth = $commands->dispatch(new AuthenticateCommand('doc@das.local', 'docpass123'));
        $adminAuth = $commands->dispatch(new AuthenticateCommand('sys@das.local', 'adminpass'));

        if ($patientAuth->status !== 'user' || $doctorAuth->status !== 'doctor' || $doctorAuth->actorId !== 42 || $adminAuth->status !== 'system') {
            throw new RuntimeException('3-table authentication contract check failed');
        }

        // Forgot password requires Redis OTP verification before reset succeeds
        $unverifiedReset = $commands->dispatch(new ResetPasswordCommand('alice@example.com', 'NewPass123!'));
        if ($unverifiedReset['status'] !== 'error') {
            throw new RuntimeException('Password reset without OTP verification must be rejected');
        }
        $reqReset = $commands->dispatch(new RequestPasswordResetCommand('alice@example.com'));
        $resetOtp = $otpStore->accountOtps['alice@example.com']['otp'] ?? 0;
        if (!$reqReset['valid'] || $resetOtp < 100000) {
            throw new RuntimeException('RequestPasswordResetCommand failed to store OTP');
        }
        $verReset = $commands->dispatch(new VerifyOtpCommand('alice@example.com', $resetOtp, 'forget'));
        $okReset = $commands->dispatch(new ResetPasswordCommand('alice@example.com', 'NewPass123!'));
        if ($verReset['status'] !== 'success' || $okReset['status'] !== 'success') {
            throw new RuntimeException('Verified password reset flow failed');
        }

        // Profile edit: changing name only (email unchanged) succeeds without new email OTP
        $nameOnly = $commands->dispatch(new UpdateProfileCommand(1, 'Alice Updated', 'alice@example.com'));
        if (($nameOnly['status'] ?? '') !== 'success') {
            throw new RuntimeException('Name-only profile update should succeed');
        }

        // Profile edit: changing to an unverified email MUST be rejected
        $unverifiedEdit = $commands->dispatch(new UpdateProfileCommand(1, 'Alice Updated', 'unverified@example.com'));
        if (($unverifiedEdit['status'] ?? '') !== 'error' || $userRepo->findById(1)?->email() !== 'alice@example.com') {
            throw new RuntimeException('Unverified email change must be rejected');
        }

        // Requesting email change OTP for an email taken by a doctor/admin must be rejected
        $dupOtp = $commands->dispatch(new RequestEmailChangeOtpCommand(1, 'doc@das.local', 654321));
        if (($dupOtp['status'] ?? '') !== 'error') {
            throw new RuntimeException('Duplicate email OTP request must be rejected');
        }

        // Requesting + verifying email change OTP via OtpStore enables verified profile update
        $otpReq = $commands->dispatch(new RequestEmailChangeOtpCommand(1, 'alice.new@example.com', 654321));
        if (($otpReq['status'] ?? '') !== 'success') {
            throw new RuntimeException('Email change OTP request failed');
        }
        $badEmailOtp = $commands->dispatch(new VerifyEmailChangeOtpCommand(1, 'alice.new@example.com', '000000'));
        if (($badEmailOtp['status'] ?? '') !== 'error') {
            throw new RuntimeException('Invalid email change OTP must be rejected');
        }
        $goodEmailOtp = $commands->dispatch(new VerifyEmailChangeOtpCommand(1, 'alice.new@example.com', '654321'));
        if (($goodEmailOtp['status'] ?? '') !== 'success') {
            throw new RuntimeException('Valid email change OTP verification failed');
        }
        $verifiedEdit = $commands->dispatch(new UpdateProfileCommand(1, 'Alice New', 'alice.new@example.com'));
        if (($verifiedEdit['status'] ?? '') !== 'success' || $userRepo->findById(1)?->email() !== 'alice.new@example.com' || $otpStore->getVerifiedEmailChange(1) !== null) {
            throw new RuntimeException('Verified email change failed to persist or clear verification marker');
        }

        return 15;
    }
}
